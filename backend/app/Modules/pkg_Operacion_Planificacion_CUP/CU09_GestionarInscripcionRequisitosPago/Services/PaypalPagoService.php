<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Services;

use App\Models\Pago;
use App\Models\PasarelaPago;
use App\Models\Postulante;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class PaypalPagoService
{
    public function __construct(private readonly PostulanteService $postulanteService)
    {
    }

    public function validarConfiguracionPaypal(): array
    {
        $config = [
            'mode' => (string) config('services.paypal.mode', 'sandbox'),
            'client_id' => (string) config('services.paypal.client_id'),
            'client_secret' => (string) config('services.paypal.client_secret'),
            'base_url' => rtrim((string) config('services.paypal.base_url', 'https://api-m.sandbox.paypal.com'), '/'),
            'currency' => (string) config('services.paypal.currency', 'USD'),
        ];

        foreach (['client_id', 'client_secret', 'base_url', 'currency'] as $campo) {
            if ($config[$campo] === '') {
                throw new RuntimeException('La configuracion de PayPal no esta completa en el backend.', 500);
            }
        }

        return $config;
    }

    public function obtenerAccessToken(array $config): string
    {
        $response = Http::asForm()
            ->withBasicAuth($config['client_id'], $config['client_secret'])
            ->post($config['base_url'].'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('No se pudo autenticar con PayPal Sandbox.', 422);
        }

        $token = (string) $response->json('access_token', '');

        if ($token === '') {
            throw new RuntimeException('PayPal no devolvio un access token valido.', 422);
        }

        return $token;
    }

    public function validarPagoPendiente(array $data, bool $permitirConfirmado = false): Pago
    {
        $pago = Pago::query()
            ->with(['postulante.persona', 'pasarelaPago'])
            ->find((int) $data['pago_id']);

        if (! $pago) {
            throw new RuntimeException('No se encontro el pago seleccionado.', 404);
        }

        $postulante = $pago->postulante;

        if (! $postulante) {
            throw new RuntimeException('El pago no tiene un postulante valido asociado.', 422);
        }

        if (! empty($data['postulante_id']) && $postulante->id !== (int) $data['postulante_id']) {
            throw new RuntimeException('El pago no pertenece al postulante indicado.', 422);
        }

        if (! empty($data['codigo_registro']) && strcasecmp((string) $postulante->codigo_registro, (string) $data['codigo_registro']) !== 0) {
            throw new RuntimeException('El codigo de registro no coincide con el pago seleccionado.', 422);
        }

        if (! empty($data['ci']) && strcasecmp((string) $postulante->persona?->ci, (string) $data['ci']) !== 0) {
            throw new RuntimeException('El CI no coincide con el postulante del pago.', 422);
        }

        if ($pago->estado === 'CONFIRMADO') {
            if ($permitirConfirmado) {
                return $pago;
            }

            throw new RuntimeException('El pago seleccionado ya se encuentra confirmado.', 422);
        }

        if ($pago->estado !== 'PENDIENTE') {
            throw new RuntimeException('Solo se puede procesar un pago que sigue pendiente.', 422);
        }

        return $pago;
    }

    public function crearOrdenPaypal(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $config = $this->validarConfiguracionPaypal();
        $pago = $this->validarPagoPendiente($data);
        $pasarelaPaypal = $this->buscarPasarelaPaypal();
        $accessToken = $this->obtenerAccessToken($config);
        $amount = $this->obtenerMontoPaypal($pago);

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post($config['base_url'].'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => 'PAGO-'.$pago->id,
                    'custom_id' => (string) $pago->id,
                    'description' => 'Pago CUP FICCT',
                    'amount' => [
                        'currency_code' => $config['currency'],
                        'value' => $amount,
                    ],
                ]],
                'application_context' => [
                    'brand_name' => 'CUP FICCT',
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                ],
            ]);

        if (! $response->successful()) {
            $mensaje = (string) ($response->json('message') ?? 'No se pudo crear la orden en PayPal.');
            throw new RuntimeException($mensaje, 422);
        }

        $body = $response->json();
        $orderId = (string) ($body['id'] ?? '');

        if ($orderId === '') {
            throw new RuntimeException('PayPal no devolvio un order_id valido.', 422);
        }

        $antes = $this->mapPagoBasico($pago);

        $pago->update([
            'pasarela_pago_id' => $pasarelaPaypal->id,
            'moneda' => $config['currency'],
            'referencia_externa' => $orderId,
            'respuesta_pasarela' => $this->mezclarRespuestaPasarela($pago->respuesta_pasarela, [
                'paypal_creacion' => $body,
            ]),
        ]);

        $pago->refresh()->load(['postulante.persona', 'pasarelaPago']);

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            $pago->id,
            'Orden PayPal creada para el pago pendiente.',
            $antes,
            $this->mapPagoBasico($pago) + ['paypal_order_id' => $orderId],
            $ipOrigen
        );

        return [
            'order_id' => $orderId,
            'status' => (string) ($body['status'] ?? 'CREATED'),
            'amount' => $amount,
            'currency' => $config['currency'],
        ];
    }

    public function capturarOrdenPaypal(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $config = $this->validarConfiguracionPaypal();
        $pago = $this->validarPagoPendiente($data, true);

        if ($pago->estado === 'CONFIRMADO') {
            return $this->armarRespuestaPagoConfirmado($pago, false, 'El pago ya se encontraba confirmado.');
        }

        $accessToken = $this->obtenerAccessToken($config);
        $orderId = trim((string) $data['order_id']);

        // Se valida que la orden capturada sea la misma creada para este pago.
        if (blank($pago->referencia_externa)) {
            throw new RuntimeException('El pago no tiene una orden PayPal creada previamente.', 422);
        }

        if (strcasecmp((string) $pago->referencia_externa, $orderId) !== 0) {
            throw new RuntimeException('La orden PayPal no corresponde al pago seleccionado.', 422);
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post($config['base_url'].'/v2/checkout/orders/'.$orderId.'/capture');

        if (! $response->successful()) {
            $mensaje = (string) ($response->json('message') ?? 'No se pudo capturar la orden de PayPal.');
            throw new RuntimeException($mensaje, 422);
        }

        $body = $response->json();
        $estadoOrden = (string) ($body['status'] ?? '');
        $capture = $this->extraerCapture($body);
        $estadoCapture = (string) ($capture['status'] ?? '');

        if ($estadoOrden !== 'COMPLETED' || $estadoCapture !== 'COMPLETED') {
            throw new RuntimeException('La orden de PayPal aun no se encuentra completada.', 422);
        }

        $this->validarMontoYMonedaCapturados($pago, $capture, $config);
        $pago = $this->confirmarPagoLocal($pago, $orderId, $capture, $body, $actorId, $ipOrigen);
        $postulanteHabilitado = $this->habilitarPostulanteSiCorresponde($pago->postulante, $actorId);

        return $this->armarRespuestaPagoConfirmado(
            $pago->refresh()->load('postulante'),
            $postulanteHabilitado,
            'Pago confirmado correctamente.'
        );
    }

    public function confirmarPagoLocal(
        Pago $pago,
        string $orderId,
        array $capture,
        array $respuestaOrden,
        int $actorId,
        ?string $ipOrigen = null
    ): Pago {
        $pasarelaPaypal = $this->buscarPasarelaPaypal();
        $antes = $this->mapPagoBasico($pago);

        $pago->update([
            'pasarela_pago_id' => $pasarelaPaypal->id,
            'estado' => 'CONFIRMADO',
            'moneda' => (string) ($capture['amount']['currency_code'] ?? config('services.paypal.currency', 'USD')),
            'codigo_transaccion' => (string) ($capture['id'] ?? $pago->codigo_transaccion),
            'referencia_externa' => $orderId,
            'fecha_confirmacion' => now(),
            'respuesta_pasarela' => $this->mezclarRespuestaPasarela($pago->respuesta_pasarela, [
                'paypal_captura' => $respuestaOrden,
            ]),
            'confirmado_por_usuario_id' => $actorId,
            'observacion' => 'Pago confirmado por PayPal Sandbox.',
        ]);

        $pago->refresh()->load(['postulante.persona', 'pasarelaPago']);

        $this->registrarBitacora(
            $actorId,
            'CONFIRMAR_PAGO',
            $pago->id,
            'Pago confirmado mediante PayPal Sandbox.',
            $antes,
            $this->mapPagoBasico($pago) + [
                'paypal_order_id' => $orderId,
                'paypal_capture_id' => $capture['id'] ?? null,
            ],
            $ipOrigen
        );

        return $pago;
    }

    public function habilitarPostulanteSiCorresponde(Postulante $postulante, int $actorId): bool
    {
        $postulante->refresh();

        if (! in_array($postulante->estado, ['PENDIENTE', 'OBSERVADO'], true)) {
            return $postulante->estado === 'HABILITADO';
        }

        try {
            $this->postulanteService->validarRequisitos($postulante);
        } catch (RuntimeException) {
            return false;
        }

        if (blank($postulante->codigo_registro)) {
            $postulante->update([
                'codigo_registro' => $this->postulanteService->generarCodigoRegistro($postulante),
            ]);
            $postulante->refresh();
        }

        try {
            DB::statement('CALL sp_habilitar_postulante(?, ?)', [$postulante->id, $actorId]);
        } catch (Throwable) {
            return false;
        }

        $postulante->refresh();

        return $postulante->estado === 'HABILITADO';
    }

    public function registrarBitacora(
        int $actorId,
        string $accion,
        int $registroId,
        string $descripcion,
        ?array $datosAntes = null,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        $this->postulanteService->registrarBitacora(
            $actorId,
            $accion,
            'PAGO',
            $registroId,
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarPasarelaPaypal(): PasarelaPago
    {
        $pasarela = PasarelaPago::query()
            ->where('estado', 'ACTIVO')
            ->where(function ($query) {
                $query->whereRaw('UPPER(proveedor) = ?', ['PAYPAL'])
                    ->orWhereRaw('UPPER(nombre) LIKE ?', ['%PAYPAL%']);
            })
            ->orderBy('id')
            ->first();

        if (! $pasarela) {
            throw new RuntimeException('No existe una pasarela PayPal activa para procesar el pago.', 422);
        }

        return $pasarela;
    }

    private function obtenerMontoPaypal(Pago $pago): string
    {
        if ((float) $pago->monto <= 0) {
            throw new RuntimeException('El monto del pago no es valido para enviar a PayPal.', 422);
        }

        // En sandbox se usa el monto registrado como monto de prueba en USD.
        return number_format((float) $pago->monto, 2, '.', '');
    }

    private function extraerCapture(array $respuestaOrden): array
    {
        $capture = $respuestaOrden['purchase_units'][0]['payments']['captures'][0] ?? null;

        if (! is_array($capture)) {
            throw new RuntimeException('PayPal no devolvio la captura final del pago.', 422);
        }

        return $capture;
    }

    private function validarMontoYMonedaCapturados(Pago $pago, array $capture, array $config): void
    {
        // PayPal confirma el pago, pero igual se valida monto y moneda contra la BD.
        $montoLocal = $this->obtenerMontoPaypal($pago);
        $montoConfirmado = number_format((float) ($capture['amount']['value'] ?? 0), 2, '.', '');
        $monedaConfirmada = (string) ($capture['amount']['currency_code'] ?? '');
        $monedaLocal = (string) $config['currency'];

        if ($montoConfirmado !== $montoLocal) {
            throw new RuntimeException('El monto confirmado por PayPal no coincide con el pago local.', 422);
        }

        if (strcasecmp($monedaConfirmada, $monedaLocal) !== 0) {
            throw new RuntimeException('La moneda confirmada por PayPal no coincide con la configuracion local.', 422);
        }
    }

    private function armarRespuestaPagoConfirmado(Pago $pago, bool $postulanteHabilitado, string $mensaje): array
    {
        $respuesta = $pago->respuesta_pasarela ?? [];
        $capture = $respuesta['paypal_captura']['purchase_units'][0]['payments']['captures'][0] ?? [];

        return [
            'pago_id' => $pago->id,
            'estado_pago' => $pago->estado,
            'paypal_order_id' => $pago->referencia_externa,
            'paypal_capture_id' => $capture['id'] ?? $pago->codigo_transaccion,
            'postulante_habilitado' => $postulanteHabilitado,
            'mensaje' => $mensaje,
        ];
    }

    private function mapPagoBasico(Pago $pago): array
    {
        return [
            'id' => $pago->id,
            'postulante_id' => $pago->postulante_id,
            'pasarela_pago_id' => $pago->pasarela_pago_id,
            'monto' => (float) $pago->monto,
            'moneda' => $pago->moneda,
            'codigo_transaccion' => $pago->codigo_transaccion,
            'referencia_externa' => $pago->referencia_externa,
            'estado' => $pago->estado,
            'fecha_confirmacion' => optional($pago->fecha_confirmacion)->toISOString(),
        ];
    }

    private function mezclarRespuestaPasarela($actual, array $nueva): array
    {
        return array_merge(is_array($actual) ? $actual : [], $nueva);
    }
}
