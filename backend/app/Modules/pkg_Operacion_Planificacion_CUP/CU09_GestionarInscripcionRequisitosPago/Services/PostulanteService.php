<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Services;

use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\Ciudad;
use App\Models\Gestion;
use App\Models\Pago;
use App\Models\PasarelaPago;
use App\Models\Persona;
use App\Models\Postulante;
use App\Models\PostulanteRequisito;
use App\Models\Requisito;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PostulanteService
{
    public function listarPostulantes(): array
    {
        return Postulante::query()
            ->with($this->relations())
            ->orderByDesc('id')
            ->get()
            ->map(fn (Postulante $postulante) => $this->mapPostulante($postulante))
            ->all();
    }

    public function preRegistrarPostulante(array $data, ?string $ipOrigen = null): array
    {
        $personaExistente = $this->validarPreRegistro($data);

        $postulante = DB::transaction(function () use ($data, $personaExistente) {
            // El postulante no inicia sesion; solo deja sus datos iniciales.
            if ($personaExistente) {
                $personaExistente->update([
                    'ci' => trim($data['ci']),
                    'nombres' => trim($data['nombres']),
                    'apellido_paterno' => trim($data['apellido_paterno']),
                    'apellido_materno' => trim($data['apellido_materno']),
                    'sexo' => $data['sexo'],
                    'telefono' => $data['telefono'] ?? null,
                    'correo' => trim($data['correo']),
                ]);

                $persona = $personaExistente->refresh();
            } else {
                $persona = Persona::query()->create([
                    'ci' => trim($data['ci']),
                    'nombres' => trim($data['nombres']),
                    'apellido_paterno' => trim($data['apellido_paterno']),
                    'apellido_materno' => trim($data['apellido_materno']),
                    'sexo' => $data['sexo'],
                    'telefono' => $data['telefono'] ?? null,
                    'correo' => trim($data['correo']),
                    'estado' => 'ACTIVO',
                ]);
            }

            return Postulante::query()->create([
                'gestion_id' => (int) $data['gestion_id'],
                'persona_id' => $persona->id,
                'ciudad_id' => (int) $data['ciudad_id'],
                // La preinscripcion no genera codigo oficial porque aun falta validar documentos.
                'codigo_registro' => null,
                'colegio_procedencia' => trim($data['colegio_procedencia']),
                'carrera_primera_id' => (int) $data['carrera_primera_id'],
                'carrera_segunda_id' => $data['carrera_segunda_id'] ? (int) $data['carrera_segunda_id'] : null,
                'estado' => 'PENDIENTE',
                'observacion' => null,
            ]);
        });

        $postulante->load($this->relations());
        $this->registrarBitacoraPublicaPreRegistro($postulante, $ipOrigen);

        return $this->mapPostulante($postulante);
    }

    public function registrarPostulante(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarPostulante($data);

        $postulante = DB::transaction(function () use ($data) {
            $persona = Persona::query()->create([
                'ci' => trim($data['ci']),
                'nombres' => trim($data['nombres']),
                'apellido_paterno' => trim($data['apellido_paterno']),
                'apellido_materno' => trim($data['apellido_materno']),
                'sexo' => $data['sexo'],
                'telefono' => $data['telefono'] ?? null,
                'correo' => trim($data['correo']),
                'estado' => 'ACTIVO',
            ]);

            return Postulante::query()->create([
                'gestion_id' => (int) $data['gestion_id'],
                'persona_id' => $persona->id,
                'ciudad_id' => (int) $data['ciudad_id'],
                'codigo_registro' => null,
                'colegio_procedencia' => trim($data['colegio_procedencia']),
                'carrera_primera_id' => (int) $data['carrera_primera_id'],
                'carrera_segunda_id' => $data['carrera_segunda_id'] ? (int) $data['carrera_segunda_id'] : null,
                'estado' => 'PENDIENTE',
                'observacion' => $data['observacion'] ?? null,
            ]);
        });

        $postulante->load($this->relations());

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'POSTULANTE',
            $postulante->id,
            'Postulante registrado correctamente.',
            null,
            $this->mapPostulante($postulante),
            $ipOrigen
        );

        return $this->mapPostulante($postulante);
    }

    public function actualizarPostulante(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $postulante = $this->buscarPostulante($id);
        $this->validarPostulante($data, $postulante);
        $antes = $this->mapPostulante($postulante);

        DB::transaction(function () use ($postulante, $data) {
            $postulante->persona->update([
                'ci' => array_key_exists('ci', $data) ? trim($data['ci']) : $postulante->persona->ci,
                'nombres' => array_key_exists('nombres', $data) ? trim($data['nombres']) : $postulante->persona->nombres,
                'apellido_paterno' => array_key_exists('apellido_paterno', $data) ? trim($data['apellido_paterno']) : $postulante->persona->apellido_paterno,
                'apellido_materno' => array_key_exists('apellido_materno', $data) ? trim($data['apellido_materno']) : $postulante->persona->apellido_materno,
                'sexo' => $data['sexo'] ?? $postulante->persona->sexo,
                'telefono' => array_key_exists('telefono', $data) ? $data['telefono'] : $postulante->persona->telefono,
                'correo' => array_key_exists('correo', $data) ? trim($data['correo']) : $postulante->persona->correo,
            ]);

            $postulante->update([
                'gestion_id' => $data['gestion_id'] ?? $postulante->gestion_id,
                'ciudad_id' => $data['ciudad_id'] ?? $postulante->ciudad_id,
                'colegio_procedencia' => array_key_exists('colegio_procedencia', $data) ? trim($data['colegio_procedencia']) : $postulante->colegio_procedencia,
                'carrera_primera_id' => $data['carrera_primera_id'] ?? $postulante->carrera_primera_id,
                'carrera_segunda_id' => array_key_exists('carrera_segunda_id', $data)
                    ? ($data['carrera_segunda_id'] ? (int) $data['carrera_segunda_id'] : null)
                    : $postulante->carrera_segunda_id,
                'observacion' => array_key_exists('observacion', $data) ? $data['observacion'] : $postulante->observacion,
            ]);
        });

        $postulante->refresh()->load($this->relations());

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'POSTULANTE',
            $postulante->id,
            'Postulante actualizado correctamente.',
            $antes,
            $this->mapPostulante($postulante),
            $ipOrigen
        );

        return $this->mapPostulante($postulante);
    }

    public function obtenerDetallePostulante(int $id): array
    {
        return $this->mapPostulante($this->buscarPostulante($id));
    }

    public function guardarRequisitos(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $postulante = $this->buscarPostulante($id);
        $this->validarRequisitosPayload($postulante, $data);
        $antes = $this->mapPostulante($postulante);

        DB::transaction(function () use ($postulante, $data, $actorId) {
            foreach ($data['requisitos'] as $item) {
                $payload = [
                    'estado' => $item['estado'],
                    'observacion' => $item['observacion'] ?? null,
                    'actualizado_en' => now(),
                ];

                if (in_array($item['estado'], ['VALIDO', 'OBSERVADO', 'RECHAZADO'], true)) {
                    $payload['validado_por_usuario_id'] = $actorId;
                    $payload['fecha_validacion'] = now();
                } else {
                    $payload['validado_por_usuario_id'] = null;
                    $payload['fecha_validacion'] = null;
                }

                PostulanteRequisito::query()->updateOrCreate(
                    [
                        'postulante_id' => $postulante->id,
                        'requisito_id' => (int) $item['requisito_id'],
                    ],
                    $payload + ['creado_en' => now()]
                );
            }
        });

        $postulante->refresh()->load($this->relations());

        $despues = $this->mapPostulante($postulante);
        $despues['accion_logica'] = 'VALIDAR_REQUISITOS';

        $this->registrarBitacora(
            $actorId,
            'VALIDAR_REQUISITO',
            'POSTULANTE_REQUISITO',
            $postulante->id,
            'Requisitos del postulante actualizados.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapPostulante($postulante);
    }

    public function validarRequisitos(Postulante $postulante): void
    {
        $requisitosPendientes = Requisito::query()
            ->where('gestion_id', $postulante->gestion_id)
            ->where('obligatorio', true)
            ->where('estado', 'ACTIVO')
            ->whereDoesntHave('postulanteRequisitos', function ($query) use ($postulante) {
                $query->where('postulante_id', $postulante->id)
                    ->where('estado', 'VALIDO');
            })
            ->count();

        if ($requisitosPendientes > 0) {
            throw new RuntimeException('No se puede habilitar: existen requisitos obligatorios pendientes o no validos.', 422);
        }
    }

    public function registrarPago(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $postulante = $this->buscarPostulante($id);
        $this->validarPago($postulante, $data);

        $pago = Pago::query()->create([
            'postulante_id' => $postulante->id,
            'pasarela_pago_id' => (int) $data['pasarela_pago_id'],
            'monto' => $data['monto'],
            'moneda' => $data['moneda'] ?? 'BOB',
            'codigo_transaccion' => $data['codigo_transaccion'] ?? null,
            'referencia_externa' => $data['referencia_externa'] ?? null,
            'url_comprobante' => $data['url_comprobante'] ?? null,
            'estado' => 'PENDIENTE',
            'fecha_solicitud' => now(),
            'respuesta_pasarela' => $data['respuesta_pasarela'] ?? null,
            'observacion' => $data['observacion'] ?? null,
        ]);

        $pago->load('pasarelaPago');
        $postulante->refresh()->load($this->relations());

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'PAGO',
            $pago->id,
            'Pago registrado para el postulante.',
            null,
            [
                'postulante_id' => $postulante->id,
                'pago' => $this->mapPago($pago),
            ],
            $ipOrigen
        );

        return $this->mapPostulante($postulante);
    }

    public function confirmarPago(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $postulante = $this->buscarPostulante($id);
        $pago = Pago::query()->where('postulante_id', $postulante->id)->find((int) $data['pago_id']);

        if (! $pago) {
            throw new RuntimeException('Pago no encontrado para el postulante seleccionado.', 404);
        }

        if ($pago->estado === 'CONFIRMADO') {
            throw new RuntimeException('El pago seleccionado ya se encuentra confirmado.', 422);
        }

        if ($pago->estado !== 'PENDIENTE') {
            throw new RuntimeException('Solo se puede confirmar un pago que sigue pendiente.', 422);
        }

        $antes = $this->mapPago($pago->load('pasarelaPago'));

        $pago->update([
            'estado' => 'CONFIRMADO',
            'codigo_transaccion' => trim($data['codigo_transaccion']),
            'fecha_confirmacion' => $data['fecha_confirmacion'] ?? now(),
            'respuesta_pasarela' => $data['respuesta_pasarela'] ?? $pago->respuesta_pasarela,
            'confirmado_por_usuario_id' => $actorId,
            'observacion' => $data['observacion'] ?? $pago->observacion,
        ]);

        $pago->refresh()->load('pasarelaPago');
        $postulante->refresh()->load($this->relations());

        $despues = $this->mapPago($pago);
        $despues['accion_logica'] = 'CONFIRMAR_PAGO';

        $this->registrarBitacora(
            $actorId,
            'CONFIRMAR_PAGO',
            'PAGO',
            $pago->id,
            'Pago confirmado para el postulante.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapPostulante($postulante);
    }

    public function habilitarPostulante(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $postulante = $this->buscarPostulante($id);

        if (! in_array($postulante->estado, ['PENDIENTE', 'OBSERVADO'], true)) {
            throw new RuntimeException('Solo se puede habilitar un postulante pendiente u observado.', 422);
        }

        $this->validarRequisitos($postulante);
        $this->validarPago($postulante);

        $antes = $this->mapPostulante($postulante);

        DB::transaction(function () use ($postulante, $data, $actorId, $ipOrigen, $antes) {
            if (blank($postulante->codigo_registro)) {
                $postulante->update([
                    'codigo_registro' => ! empty($data['codigo_registro'])
                        ? trim($data['codigo_registro'])
                        : $this->generarCodigoRegistro($postulante),
                ]);
            }

            try {
                DB::statement('CALL sp_habilitar_postulante(?, ?)', [$postulante->id, $actorId]);
            } catch (Throwable $exception) {
                throw new RuntimeException('No se pudo habilitar el postulante: '.$exception->getMessage(), 422);
            }

            $postulante->refresh()->load($this->relations());
            $this->normalizarBitacoraHabilitacion($postulante, $actorId, $ipOrigen, $antes);
        });

        return $this->mapPostulante($this->buscarPostulante($id));
    }

    public function generarCodigoRegistro(Postulante $postulante): string
    {
        do {
            $codigo = 'CUP-'.$postulante->gestion_id.'-'.Str::upper(Str::random(6));
        } while (
            Postulante::query()
                ->where('gestion_id', $postulante->gestion_id)
                ->where('codigo_registro', $codigo)
                ->exists()
        );

        return $codigo;
    }

    public function listarCatalogos(): array
    {
        return [
            'gestiones' => Gestion::query()
                ->where('estado', '!=', 'CERRADA')
                ->orderByDesc('fecha_inicio')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'carreras' => Carrera::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'ciudades' => $this->listarCiudadesCatalogo(),
            'requisitos' => Requisito::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'gestion_id', 'nombre', 'descripcion', 'obligatorio', 'estado'])
                ->toArray(),
            'pasarelas' => PasarelaPago::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'proveedor', 'ambiente', 'estado'])
                ->toArray(),
        ];
    }

    public function listarCatalogosPublicos(): array
    {
        return [
            'gestiones' => Gestion::query()
                ->where('estado', '!=', 'CERRADA')
                ->orderByDesc('fecha_inicio')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'carreras' => Carrera::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'ciudades' => $this->listarCiudadesCatalogo(),
        ];
    }

    public function validarPreRegistro(array $data): ?Persona
    {
        $this->validarGestionYCatalogos($data);

        $ci = trim($data['ci']);
        $correo = trim($data['correo']);

        $personaPorCi = Persona::query()->whereRaw('UPPER(ci) = ?', [mb_strtoupper($ci)])->first();
        $personaPorCorreo = Persona::query()->whereRaw('LOWER(correo) = ?', [mb_strtolower($correo)])->first();

        if ($personaPorCi && $personaPorCorreo && $personaPorCi->id !== $personaPorCorreo->id) {
            throw new RuntimeException('El CI y el correo ya estan vinculados a personas distintas.', 422);
        }

        if (! $personaPorCi && $personaPorCorreo) {
            throw new RuntimeException('Ya existe una persona con el mismo correo.', 422);
        }

        $persona = $personaPorCi;

        if (! $persona) {
            return null;
        }

        $yaExisteEnGestion = Postulante::query()
            ->where('gestion_id', (int) $data['gestion_id'])
            ->where('persona_id', $persona->id)
            ->exists();

        if ($yaExisteEnGestion) {
            throw new RuntimeException('Ya existe una preinscripcion o inscripcion del postulante en la gestion seleccionada.', 422);
        }

        return $persona;
    }

    public function validarPostulante(array $data, ?Postulante $postulante = null): void
    {
        $personaId = $postulante?->persona_id;

        if (array_key_exists('ci', $data)) {
            $query = Persona::query()->whereRaw('UPPER(ci) = ?', [mb_strtoupper(trim($data['ci']))]);

            if ($personaId) {
                $query->where('id', '!=', $personaId);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe una persona con el mismo CI.', 422);
            }
        }

        if (array_key_exists('correo', $data)) {
            $query = Persona::query()->whereRaw('LOWER(correo) = ?', [mb_strtolower(trim($data['correo']))]);

            if ($personaId) {
                $query->where('id', '!=', $personaId);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe una persona con el mismo correo.', 422);
            }
        }

        $this->validarGestionYCatalogos($data, $postulante);

        $gestionId = (int) ($data['gestion_id'] ?? $postulante?->gestion_id ?? 0);
        $personaObjetivoId = $postulante?->persona_id;

        if ($postulante && array_key_exists('gestion_id', $data)) {
            $duplicado = Postulante::query()
                ->where('gestion_id', $gestionId)
                ->where('persona_id', $personaObjetivoId)
                ->where('id', '!=', $postulante->id)
                ->exists();

            if ($duplicado) {
                throw new RuntimeException('La persona ya tiene un postulante registrado en esa gestion.', 422);
            }
        }
    }

    public function validarCarreras(array $data, ?Postulante $postulante = null): void
    {
        $primeraId = (int) ($data['carrera_primera_id'] ?? $postulante?->carrera_primera_id ?? 0);
        $segundaId = array_key_exists('carrera_segunda_id', $data)
            ? ($data['carrera_segunda_id'] ? (int) $data['carrera_segunda_id'] : null)
            : $postulante?->carrera_segunda_id;

        $carreraPrimera = Carrera::query()->where('estado', 'ACTIVO')->find($primeraId);

        if (! $carreraPrimera) {
            throw new RuntimeException('La carrera de primera opcion no existe o esta inactiva.', 422);
        }

        if ($segundaId !== null) {
            if ($segundaId === $primeraId) {
                throw new RuntimeException('La segunda opcion de carrera no puede ser igual a la primera.', 422);
            }

            $carreraSegunda = Carrera::query()->where('estado', 'ACTIVO')->find($segundaId);

            if (! $carreraSegunda) {
                throw new RuntimeException('La carrera de segunda opcion no existe o esta inactiva.', 422);
            }
        }
    }

    public function validarPago(Postulante $postulante, array $data = []): void
    {
        if (array_key_exists('pasarela_pago_id', $data)) {
            $pasarela = PasarelaPago::query()->where('estado', 'ACTIVO')->find((int) $data['pasarela_pago_id']);

            if (! $pasarela) {
                throw new RuntimeException('La pasarela de pago seleccionada no existe o esta inactiva.', 422);
            }
        }

        if ($data === []) {
            $tienePagoConfirmado = Pago::query()
                ->where('postulante_id', $postulante->id)
                ->where('estado', 'CONFIRMADO')
                ->exists();

            if (! $tienePagoConfirmado) {
                throw new RuntimeException('No se puede habilitar: no existe pago confirmado.', 422);
            }
        }
    }

    public function registrarBitacora(
        int $actorId,
        string $accion,
        string $tablaAfectada,
        int $registroId,
        string $descripcion,
        ?array $datosAntes = null,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            $accion,
            $tablaAfectada,
            $registroId,
            'OPERACION_PLANIFICACION',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarPostulante(int $id): Postulante
    {
        $postulante = Postulante::query()
            ->with($this->relations())
            ->find($id);

        if (! $postulante) {
            throw new RuntimeException('Postulante no encontrado.', 404);
        }

        return $postulante;
    }

    private function validarGestionYCatalogos(array $data, ?Postulante $postulante = null): void
    {
        $gestionId = (int) ($data['gestion_id'] ?? $postulante?->gestion_id ?? 0);
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('La gestion seleccionada no existe.', 422);
        }

        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se puede registrar o actualizar postulantes en una gestion cerrada.', 422);
        }

        $this->validarCarreras($data, $postulante);

        $ciudadId = (int) ($data['ciudad_id'] ?? $postulante?->ciudad_id ?? 0);
        $ciudad = Ciudad::query()->with('clasificacionLocalidad')->find($ciudadId);

        if (! $ciudad) {
            throw new RuntimeException('La ciudad seleccionada no existe.', 422);
        }

        if ($ciudad->getAttribute('estado') !== null && $ciudad->estado !== 'ACTIVO') {
            throw new RuntimeException('La ciudad seleccionada no existe o esta inactiva.', 422);
        }
    }

    private function validarRequisitosPayload(Postulante $postulante, array $data): void
    {
        $ids = [];

        foreach ($data['requisitos'] as $item) {
            $requisitoId = (int) $item['requisito_id'];

            if (in_array($requisitoId, $ids, true)) {
                throw new RuntimeException('No se puede enviar el mismo requisito mas de una vez.', 422);
            }

            $ids[] = $requisitoId;

            $requisito = Requisito::query()
                ->where('gestion_id', $postulante->gestion_id)
                ->where('estado', 'ACTIVO')
                ->find($requisitoId);

            if (! $requisito) {
                throw new RuntimeException('Existe un requisito que no pertenece a la gestion del postulante o esta inactivo.', 422);
            }
        }
    }

    private function normalizarBitacoraHabilitacion(Postulante $postulante, int $actorId, ?string $ipOrigen, array $antes): void
    {
        $bitacora = Bitacora::query()
            ->where('usuario_id', $actorId)
            ->where('tabla_afectada', 'POSTULANTE')
            ->where('registro_id', $postulante->id)
            ->orderByDesc('id')
            ->first();

        if (! $bitacora) {
            $this->registrarBitacora(
                $actorId,
                'ACTUALIZAR',
                'POSTULANTE',
                $postulante->id,
                'Postulante habilitado para cursar el CUP.',
                $antes,
                $this->mapPostulante($postulante) + ['accion_logica' => 'HABILITAR_POSTULANTE'],
                $ipOrigen
            );

            return;
        }

        $bitacora->update([
            'accion' => 'ACTUALIZAR',
            'modulo' => 'OPERACION_PLANIFICACION',
            'descripcion' => 'Postulante habilitado para cursar el CUP.',
            'datos_antes' => $antes,
            'datos_despues' => $this->mapPostulante($postulante) + ['accion_logica' => 'HABILITAR_POSTULANTE'],
            'ip_origen' => $ipOrigen,
        ]);
    }

    private function registrarBitacoraPublicaPreRegistro(Postulante $postulante, ?string $ipOrigen): void
    {
        Bitacora::query()->create([
            'usuario_id' => null,
            'accion' => 'CREAR',
            'tabla_afectada' => 'POSTULANTE',
            'registro_id' => $postulante->id,
            'modulo' => 'OPERACION_PLANIFICACION',
            'descripcion' => 'Preinscripcion publica registrada.',
            'datos_antes' => null,
            'datos_despues' => $this->mapPostulante($postulante),
            'ip_origen' => $ipOrigen,
            'creado_en' => now(),
        ]);
    }

    private function listarCiudadesCatalogo(): array
    {
        return Ciudad::query()
            ->with('clasificacionLocalidad')
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Ciudad $ciudad) => [
                'id' => $ciudad->id,
                'nombre' => $ciudad->nombre,
                'estado' => $ciudad->estado,
                'clasificacion_localidad' => $ciudad->clasificacionLocalidad ? [
                    'id' => $ciudad->clasificacionLocalidad->id,
                    'nombre' => $ciudad->clasificacionLocalidad->nombre,
                    'estado' => $ciudad->clasificacionLocalidad->estado,
                ] : null,
            ])
            ->all();
    }

    private function relations(): array
    {
        return [
            'persona',
            'gestion',
            'ciudad.clasificacionLocalidad',
            'carreraPrimera',
            'carreraSegunda',
            'pagos.pasarelaPago',
            'postulanteRequisitos.requisito',
            'grupoPostulante.grupo',
        ];
    }

    private function mapPago(Pago $pago): array
    {
        return [
            'id' => $pago->id,
            'postulante_id' => $pago->postulante_id,
            'pasarela_pago_id' => $pago->pasarela_pago_id,
            'monto' => (float) $pago->monto,
            'moneda' => $pago->moneda,
            'codigo_transaccion' => $pago->codigo_transaccion,
            'referencia_externa' => $pago->referencia_externa,
            'url_comprobante' => $pago->url_comprobante,
            'estado' => $pago->estado,
            'fecha_solicitud' => optional($pago->fecha_solicitud)->toISOString(),
            'fecha_confirmacion' => optional($pago->fecha_confirmacion)->toISOString(),
            'observacion' => $pago->observacion,
            'pasarela' => $pago->pasarelaPago ? [
                'id' => $pago->pasarelaPago->id,
                'nombre' => $pago->pasarelaPago->nombre,
                'proveedor' => $pago->pasarelaPago->proveedor,
                'ambiente' => $pago->pasarelaPago->ambiente,
                'estado' => $pago->pasarelaPago->estado,
            ] : null,
        ];
    }

    private function mapPostulante(Postulante $postulante): array
    {
        $requisitos = $postulante->postulanteRequisitos
            ->filter(fn (PostulanteRequisito $item) => $item->requisito)
            ->sortBy(fn (PostulanteRequisito $item) => $item->requisito->nombre)
            ->map(fn (PostulanteRequisito $item) => [
                'id' => $item->id,
                'requisito_id' => $item->requisito_id,
                'estado' => $item->estado,
                'observacion' => $item->observacion,
                'fecha_validacion' => optional($item->fecha_validacion)->toISOString(),
                'requisito' => [
                    'id' => $item->requisito->id,
                    'nombre' => $item->requisito->nombre,
                    'descripcion' => $item->requisito->descripcion,
                    'obligatorio' => $item->requisito->obligatorio,
                    'estado' => $item->requisito->estado,
                ],
            ])
            ->values()
            ->all();

        $pagos = $postulante->pagos
            ->sortByDesc('id')
            ->map(fn (Pago $pago) => $this->mapPago($pago))
            ->values()
            ->all();

        $nombreCompleto = $postulante->persona
            ? trim(implode(' ', array_filter([
                $postulante->persona->nombres,
                $postulante->persona->apellido_paterno,
                $postulante->persona->apellido_materno,
            ])))
            : null;

        return [
            'id' => $postulante->id,
            'gestion_id' => $postulante->gestion_id,
            'persona_id' => $postulante->persona_id,
            'ciudad_id' => $postulante->ciudad_id,
            'codigo_registro' => $postulante->codigo_registro,
            'colegio_procedencia' => $postulante->colegio_procedencia,
            'carrera_primera_id' => $postulante->carrera_primera_id,
            'carrera_segunda_id' => $postulante->carrera_segunda_id,
            'estado' => $postulante->estado,
            'observacion' => $postulante->observacion,
            'nombre_completo' => $nombreCompleto,
            'persona' => $postulante->persona ? [
                'id' => $postulante->persona->id,
                'ci' => $postulante->persona->ci,
                'nombres' => $postulante->persona->nombres,
                'apellido_paterno' => $postulante->persona->apellido_paterno,
                'apellido_materno' => $postulante->persona->apellido_materno,
                'sexo' => $postulante->persona->sexo,
                'telefono' => $postulante->persona->telefono,
                'correo' => $postulante->persona->correo,
            ] : null,
            'gestion' => $postulante->gestion ? [
                'id' => $postulante->gestion->id,
                'codigo' => $postulante->gestion->codigo,
                'nombre' => $postulante->gestion->nombre,
                'estado' => $postulante->gestion->estado,
            ] : null,
            'ciudad' => $postulante->ciudad ? [
                'id' => $postulante->ciudad->id,
                'nombre' => $postulante->ciudad->nombre,
                'estado' => $postulante->ciudad->estado,
                // La ciudad se guarda para futuros reportes por procedencia.
                'clasificacion_localidad' => $postulante->ciudad->clasificacionLocalidad ? [
                    'id' => $postulante->ciudad->clasificacionLocalidad->id,
                    'nombre' => $postulante->ciudad->clasificacionLocalidad->nombre,
                    'estado' => $postulante->ciudad->clasificacionLocalidad->estado,
                ] : null,
            ] : null,
            'carrera_primera' => $postulante->carreraPrimera ? [
                'id' => $postulante->carreraPrimera->id,
                'codigo' => $postulante->carreraPrimera->codigo,
                'nombre' => $postulante->carreraPrimera->nombre,
                'estado' => $postulante->carreraPrimera->estado,
            ] : null,
            'carrera_segunda' => $postulante->carreraSegunda ? [
                'id' => $postulante->carreraSegunda->id,
                'codigo' => $postulante->carreraSegunda->codigo,
                'nombre' => $postulante->carreraSegunda->nombre,
                'estado' => $postulante->carreraSegunda->estado,
            ] : null,
            'requisitos' => $requisitos,
            'pagos' => $pagos,
            'grupo' => $postulante->grupoPostulante?->grupo ? [
                'id' => $postulante->grupoPostulante->grupo->id,
                'codigo' => $postulante->grupoPostulante->grupo->codigo,
                'nombre' => $postulante->grupoPostulante->grupo->nombre,
                'estado' => $postulante->grupoPostulante->grupo->estado,
            ] : null,
            'tiene_pago_confirmado' => collect($pagos)->contains(fn ($pago) => $pago['estado'] === 'CONFIRMADO'),
            'requisitos_obligatorios_validos' => ! Requisito::query()
                ->where('gestion_id', $postulante->gestion_id)
                ->where('obligatorio', true)
                ->where('estado', 'ACTIVO')
                ->whereDoesntHave('postulanteRequisitos', function ($query) use ($postulante) {
                    $query->where('postulante_id', $postulante->id)
                        ->where('estado', 'VALIDO');
                })
                ->exists(),
            'creado_en' => optional($postulante->creado_en)->toISOString(),
            'actualizado_en' => optional($postulante->actualizado_en)->toISOString(),
        ];
    }
}
