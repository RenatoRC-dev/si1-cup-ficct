<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Services;

use App\Models\AsignacionAcademica;
use App\Models\EvaluacionConfig;
use App\Models\Gestion;
use App\Models\Grupo;
use App\Models\Postulante;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GestionService
{
    public function listarGestiones(): array
    {
        return Gestion::query()
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Gestion $gestion) => $this->mapGestion($gestion))
            ->all();
    }

    public function crearGestion(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarStore($data);

        $gestion = DB::transaction(fn () => Gestion::query()->create([
            'codigo' => trim($data['codigo']),
            'nombre' => trim($data['nombre']),
            'fecha_inicio' => $data['fecha_inicio'],
            'fecha_fin' => $data['fecha_fin'],
            'capacidad_maxima_grupo' => (int) $data['capacidad_maxima_grupo'],
            'nota_minima_aprobacion' => $data['nota_minima_aprobacion'],
            'estado' => $data['estado'] ?? 'PLANIFICADA',
            'observacion' => $data['observacion'] ?? null,
        ]));

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            $gestion->id,
            'Gestión CUP creada.',
            null,
            $this->mapGestion($gestion),
            $ipOrigen
        );

        return $this->mapGestion($gestion);
    }

    public function actualizarGestion(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->buscarGestion($id);
        $this->validarUpdate($gestion, $data);
        $antes = $this->mapGestion($gestion);

        $gestion->update([
            'codigo' => array_key_exists('codigo', $data) ? trim($data['codigo']) : $gestion->codigo,
            'nombre' => array_key_exists('nombre', $data) ? trim($data['nombre']) : $gestion->nombre,
            'fecha_inicio' => $data['fecha_inicio'] ?? $gestion->fecha_inicio,
            'fecha_fin' => $data['fecha_fin'] ?? $gestion->fecha_fin,
            'capacidad_maxima_grupo' => $data['capacidad_maxima_grupo'] ?? $gestion->capacidad_maxima_grupo,
            'nota_minima_aprobacion' => $data['nota_minima_aprobacion'] ?? $gestion->nota_minima_aprobacion,
            'observacion' => array_key_exists('observacion', $data) ? $data['observacion'] : $gestion->observacion,
        ]);

        $gestion->refresh();

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            $gestion->id,
            'Gestión CUP actualizada.',
            $antes,
            $this->mapGestion($gestion),
            $ipOrigen
        );

        return $this->mapGestion($gestion);
    }

    public function obtenerDetalleGestion(int $id): array
    {
        return $this->mapGestion($this->buscarGestion($id));
    }

    public function activarGestion(int $id, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->buscarGestion($id);
        $this->validarActivacion($gestion);
        $antes = $this->mapGestion($gestion);

        $gestion->update(['estado' => 'ACTIVA']);
        $gestion->refresh();

        $despues = $this->mapGestion($gestion);
        $despues['accion_logica'] = 'ACTIVAR';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            $gestion->id,
            'Gestión CUP activada.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapGestion($gestion);
    }

    public function cerrarGestion(int $id, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->buscarGestion($id);
        $this->validarCierre($gestion);
        $antes = $this->mapGestion($gestion);

        $gestion->update(['estado' => 'CERRADA']);
        $gestion->refresh();

        $despues = $this->mapGestion($gestion);
        $despues['accion_logica'] = 'CERRAR';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            $gestion->id,
            'Gestión CUP cerrada.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapGestion($gestion);
    }

    public function validarStore(array $data): void
    {
        $this->validarCodigoUnico(trim($data['codigo']));
        $this->validarNombreUnico(trim($data['nombre']));
    }

    public function validarUpdate(Gestion $gestion, array $data): void
    {
        $this->validarGestionCerrada($gestion, $data);

        if (array_key_exists('codigo', $data)) {
            $this->validarCodigoUnico(trim($data['codigo']), $gestion->id);
        }

        if (array_key_exists('nombre', $data)) {
            $this->validarNombreUnico(trim($data['nombre']), $gestion->id);
        }

        $fechaInicio = $data['fecha_inicio'] ?? optional($gestion->fecha_inicio)->format('Y-m-d');
        $fechaFin = $data['fecha_fin'] ?? optional($gestion->fecha_fin)->format('Y-m-d');

        if ($fechaInicio && $fechaFin && $fechaFin < $fechaInicio) {
            throw new RuntimeException('La fecha de fin debe ser mayor o igual a la fecha de inicio.', 422);
        }
    }

    public function validarActivacion(Gestion $gestion): void
    {
        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se puede activar una gestión que ya está cerrada.', 422);
        }
    }

    public function validarCierre(Gestion $gestion): void
    {
        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('La gestión ya se encuentra cerrada.', 422);
        }

        $procesosPendientes = [];

        if (Postulante::query()->where('gestion_id', $gestion->id)->whereIn('estado', ['PENDIENTE', 'OBSERVADO', 'HABILITADO'])->exists()) {
            $procesosPendientes[] = 'postulantes pendientes';
        }

        if (Grupo::query()->where('gestion_id', $gestion->id)->where('estado', 'ACTIVO')->exists()) {
            $procesosPendientes[] = 'grupos activos';
        }

        if (AsignacionAcademica::query()->where('gestion_id', $gestion->id)->where('estado', 'ACTIVO')->exists()) {
            $procesosPendientes[] = 'asignaciones académicas activas';
        }

        if (EvaluacionConfig::query()->where('gestion_id', $gestion->id)->where('estado', 'ACTIVO')->exists()) {
            $procesosPendientes[] = 'evaluaciones activas';
        }

        if ($procesosPendientes !== []) {
            throw new RuntimeException(
                'No se puede cerrar la gestión porque existen procesos pendientes: '.implode(', ', $procesosPendientes).'.',
                422
            );
        }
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
        BitacoraHelper::registrar(
            $actorId,
            $accion,
            'GESTION',
            $registroId,
            'CONFIGURACION_ACADEMICA',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarGestion(int $id): Gestion
    {
        $gestion = Gestion::query()->find($id);

        if (! $gestion) {
            throw new RuntimeException('Gestión no encontrada.', 404);
        }

        return $gestion;
    }

    private function validarCodigoUnico(string $codigo, ?int $ignoreId = null): void
    {
        $query = Gestion::query()->whereRaw('UPPER(codigo) = ?', [mb_strtoupper($codigo)]);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new RuntimeException('Ya existe una gestión con el mismo código.', 422);
        }
    }

    private function validarNombreUnico(string $nombre, ?int $ignoreId = null): void
    {
        $query = Gestion::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)]);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new RuntimeException('Ya existe una gestión con el mismo nombre.', 422);
        }
    }

    private function validarGestionCerrada(Gestion $gestion, array $data): void
    {
        if ($gestion->estado !== 'CERRADA') {
            return;
        }

        $camposCriticos = [
            'codigo' => $gestion->codigo,
            'nombre' => $gestion->nombre,
            'fecha_inicio' => optional($gestion->fecha_inicio)->format('Y-m-d'),
            'fecha_fin' => optional($gestion->fecha_fin)->format('Y-m-d'),
            'capacidad_maxima_grupo' => (string) $gestion->capacidad_maxima_grupo,
            'nota_minima_aprobacion' => (string) ((float) $gestion->nota_minima_aprobacion),
            'estado' => $gestion->estado,
        ];

        foreach ($camposCriticos as $campo => $valorActual) {
            if (! array_key_exists($campo, $data)) {
                continue;
            }

            $valorNuevo = $data[$campo];

            if (in_array($campo, ['capacidad_maxima_grupo', 'nota_minima_aprobacion'], true)) {
                $valorNuevo = (string) ((float) $valorNuevo);
            }

            if ($campo === 'fecha_inicio' || $campo === 'fecha_fin') {
                $valorNuevo = $valorNuevo ? (string) $valorNuevo : null;
            }

            if ((string) $valorNuevo !== (string) $valorActual) {
                throw new RuntimeException('No se pueden modificar datos críticos de una gestión cerrada.', 422);
            }
        }
    }

    private function mapGestion(Gestion $gestion): array
    {
        return [
            'id' => $gestion->id,
            'codigo' => $gestion->codigo,
            'nombre' => $gestion->nombre,
            'fecha_inicio' => optional($gestion->fecha_inicio)->format('Y-m-d'),
            'fecha_fin' => optional($gestion->fecha_fin)->format('Y-m-d'),
            'capacidad_maxima_grupo' => $gestion->capacidad_maxima_grupo,
            'nota_minima_aprobacion' => (float) $gestion->nota_minima_aprobacion,
            'estado' => $gestion->estado,
            'observacion' => $gestion->observacion,
            'creado_en' => optional($gestion->creado_en)->toISOString(),
            'actualizado_en' => optional($gestion->actualizado_en)->toISOString(),
        ];
    }
}
