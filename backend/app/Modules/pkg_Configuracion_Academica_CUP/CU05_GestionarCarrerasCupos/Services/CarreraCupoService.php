<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Services;

use App\Models\Carrera;
use App\Models\Gestion;
use App\Models\GestionCarreraCupo;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CarreraCupoService
{
    public function listarCarreras(): array
    {
        return Carrera::query()
            ->withCount('gestionCarreraCupos')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Carrera $carrera) => $this->mapCarrera($carrera))
            ->all();
    }

    public function crearCarrera(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarCarrera($data);

        $carrera = Carrera::query()->create([
            'codigo' => trim($data['codigo']),
            'nombre' => trim($data['nombre']),
            'estado' => $data['estado'] ?? 'ACTIVO',
        ]);

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'CARRERA',
            $carrera->id,
            'Carrera creada.',
            null,
            $this->mapCarrera($carrera),
            $ipOrigen
        );

        return $this->mapCarrera($carrera);
    }

    public function actualizarCarrera(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $carrera = $this->buscarCarrera($id);
        $this->validarCarrera($data, $carrera);
        $this->validarCambiosHistoricos($carrera, $data);
        $antes = $this->mapCarrera($carrera);

        $carrera->update([
            'codigo' => trim($data['codigo']),
            'nombre' => trim($data['nombre']),
            'estado' => $data['estado'] ?? $carrera->estado,
        ]);

        $carrera->refresh();

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'CARRERA',
            $carrera->id,
            'Carrera actualizada.',
            $antes,
            $this->mapCarrera($carrera),
            $ipOrigen
        );

        return $this->mapCarrera($carrera);
    }

    public function obtenerDetalleCarrera(int $id): array
    {
        return $this->mapCarrera($this->buscarCarrera($id));
    }

    public function cambiarEstadoCarrera(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de carrera no válido.', 422);
        }

        $carrera = $this->buscarCarrera($id);
        $this->validarCambioEstado($carrera, $estado);
        $antes = $this->mapCarrera($carrera);

        $carrera->update(['estado' => $estado]);
        $carrera->refresh();

        $despues = $this->mapCarrera($carrera);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'CARRERA',
            $carrera->id,
            'Estado de carrera actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapCarrera($carrera);
    }

    public function guardarCuposGestion(int $gestionId, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestion($gestionId);
        $this->validarCupos($data, $gestion);

        $antes = $this->consultarCuposGestion($gestionId);

        DB::transaction(function () use ($gestionId, $data) {
            foreach ($data['cupos'] as $item) {
                GestionCarreraCupo::query()->updateOrCreate(
                    [
                        'gestion_id' => $gestionId,
                        'carrera_id' => (int) $item['carrera_id'],
                    ],
                    [
                        'cupo' => (int) $item['cupo'],
                        'estado' => $item['estado'] ?? 'ACTIVO',
                    ]
                );
            }
        });

        $despues = $this->consultarCuposGestion($gestionId);
        $despues['accion_logica'] = 'ASIGNAR_CUPO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'GESTION_CARRERA_CUPO',
            $gestion->id,
            'Cupos por carrera actualizados para la gestión seleccionada.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->consultarCuposGestion($gestionId);
    }

    public function consultarCuposGestion(int $gestionId): array
    {
        $gestion = $this->validarGestion($gestionId);

        $cuposActuales = GestionCarreraCupo::query()
            ->where('gestion_id', $gestion->id)
            ->get()
            ->keyBy('carrera_id');

        $carreras = Carrera::query()
            ->orderBy('nombre')
            ->get()
            ->map(function (Carrera $carrera) use ($cuposActuales) {
                $cupo = $cuposActuales->get($carrera->id);

                return [
                    'carrera_id' => $carrera->id,
                    'codigo' => $carrera->codigo,
                    'nombre' => $carrera->nombre,
                    'estado_carrera' => $carrera->estado,
                    'gestion_carrera_cupo_id' => $cupo?->id,
                    'cupo' => $cupo?->cupo,
                    'estado' => $cupo?->estado ?? 'ACTIVO',
                ];
            })
            ->values()
            ->all();

        return [
            'gestion' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
            ],
            'cupos' => $carreras,
        ];
    }

    public function validarCarrera(array $data, ?Carrera $carrera = null): void
    {
        $codigo = trim($data['codigo']);
        $nombre = trim($data['nombre']);

        $codigoQuery = Carrera::query()->whereRaw('UPPER(codigo) = ?', [mb_strtoupper($codigo)]);
        $nombreQuery = Carrera::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)]);

        if ($carrera) {
            $codigoQuery->where('id', '!=', $carrera->id);
            $nombreQuery->where('id', '!=', $carrera->id);
        }

        if ($codigoQuery->exists()) {
            throw new RuntimeException('Ya existe una carrera con el mismo código.', 422);
        }

        if ($nombreQuery->exists()) {
            throw new RuntimeException('Ya existe una carrera con el mismo nombre.', 422);
        }
    }

    public function validarCupos(array $data, Gestion $gestion): void
    {
        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se pueden modificar cupos de una gestión cerrada.', 422);
        }

        // Validamos esto en backend porque el frontend puede ser saltado.
        $carrerasEnPayload = [];

        foreach ($data['cupos'] as $item) {
            $carreraId = (int) ($item['carrera_id'] ?? 0);

            if (in_array($carreraId, $carrerasEnPayload, true)) {
                throw new RuntimeException('No se puede enviar la misma carrera más de una vez.', 422);
            }

            $carrerasEnPayload[] = $carreraId;

            $carrera = Carrera::query()->find($carreraId);

            if (! $carrera) {
                throw new RuntimeException('La carrera seleccionada no existe.', 422);
            }

            // Así devolvemos un mensaje claro sin depender sólo de la FK.
            if ($carrera->estado !== 'ACTIVO') {
                throw new RuntimeException('No se puede asignar cupo a una carrera inactiva.', 422);
            }

            if ((int) $item['cupo'] <= 0) {
                throw new RuntimeException('El cupo debe ser mayor a 0.', 422);
            }
        }
    }

    public function validarGestion(int $gestionId): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestión no encontrada.', 404);
        }

        return $gestion;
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
            'CONFIGURACION_ACADEMICA',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarCarrera(int $id): Carrera
    {
        $carrera = Carrera::query()->find($id);

        if (! $carrera) {
            throw new RuntimeException('Carrera no encontrada.', 404);
        }

        return $carrera;
    }

    private function validarCambioEstado(Carrera $carrera, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        $tieneCuposVigentes = GestionCarreraCupo::query()
            ->where('carrera_id', $carrera->id)
            ->where('estado', 'ACTIVO')
            ->whereHas('gestion', fn ($query) => $query->where('estado', '!=', 'CERRADA'))
            ->exists();

        if ($tieneCuposVigentes) {
            throw new RuntimeException('No se puede inactivar la carrera porque tiene cupos activos en una gestión vigente.', 422);
        }
    }

    private function validarCambiosHistoricos(Carrera $carrera, array $data): void
    {
        $tieneHistorialCerrado = GestionCarreraCupo::query()
            ->where('carrera_id', $carrera->id)
            ->whereHas('gestion', fn ($query) => $query->where('estado', 'CERRADA'))
            ->exists();

        if (! $tieneHistorialCerrado) {
            return;
        }

        $codigoNuevo = trim($data['codigo']);
        $nombreNuevo = trim($data['nombre']);

        if ($codigoNuevo !== $carrera->codigo || $nombreNuevo !== $carrera->nombre) {
            throw new RuntimeException('No se puede modificar código o nombre porque la carrera ya forma parte de una gestión cerrada.', 422);
        }
    }

    private function mapCarrera(Carrera $carrera): array
    {
        return [
            'id' => $carrera->id,
            'codigo' => $carrera->codigo,
            'nombre' => $carrera->nombre,
            'estado' => $carrera->estado,
            'cantidad_cupos_configurados' => $carrera->gestion_carrera_cupos_count ?? null,
            'creado_en' => optional($carrera->creado_en)->toISOString(),
            'actualizado_en' => optional($carrera->actualizado_en)->toISOString(),
        ];
    }
}
