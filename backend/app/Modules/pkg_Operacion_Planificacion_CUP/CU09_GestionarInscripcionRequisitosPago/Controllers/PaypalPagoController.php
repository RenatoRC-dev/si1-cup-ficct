<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\CapturarOrdenPaypalRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\CrearOrdenPaypalRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Services\PaypalPagoService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class PaypalPagoController extends Controller
{
    public function __construct(private readonly PaypalPagoService $paypalPagoService)
    {
    }

    public function crearOrden(CrearOrdenPaypalRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->paypalPagoService->crearOrdenPaypal(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Orden PayPal creada correctamente.',
            201
        ));
    }

    public function capturarOrden(CapturarOrdenPaypalRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->paypalPagoService->capturarOrdenPaypal(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Pago PayPal procesado correctamente.'
        ));
    }

    private function executeForAdmin(Request $request, callable $callback)
    {
        try {
            $roles = $request->attributes->get('cup_roles', []);

            if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
                throw new RuntimeException('No tiene permisos para procesar pagos con PayPal.', 403);
            }

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }
}
