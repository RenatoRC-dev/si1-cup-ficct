<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU15_GestionarAdmisionCupos\Services;

use App\Models\Gestion;
use App\Models\GestionCarreraCupo;
use App\Models\ResultadoAcademico;
use App\Models\ResultadoAdmision;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class AdmisionService
{
    // CU15 usa los aprobados generados en CU14.
    public function listarGestiones(): array
    {
        return Gestion::query()
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(function (Gestion $gestion) {
                $resultados = ResultadoAdmision::query()->where('gestion_id', $gestion->id);

                return [
                    'id' => $gestion->id,
                    'codigo' => $gestion->codigo,
                    'nombre' => $gestion->nombre,
                    'estado' => $gestion->estado,
                    'resultados_academicos_generados' => ResultadoAcademico::query()
                        ->where('gestion_id', $gestion->id)
                        ->exists(),
                    'aprobados_academicos' => ResultadoAcademico::query()
                        ->where('gestion_id', $gestion->id)
                        ->where('estado', 'APROBADO')
                        ->count(),
                    'cupos_totales' => (int) GestionCarreraCupo::query()
                        ->where('gestion_id', $gestion->id)
                        ->where('estado', 'ACTIVO')
                        ->sum('cupo'),
                    'resultados_admision' => $resultados->count(),
                    'publicado' => $resultados->where('publicado', true)->exists(),
                ];
            })
            ->all();
    }

    public function obtenerDetalleAdmision(int $gestionId): array
    {
        $gestion = $this->validarGestion($gestionId);
        $aprobados = $this->consultarAprobados($gestion);
        $cupos = $this->consultarCupos($gestion);
        $resultados = $this->consultarResultadosAdmision($gestion);
        $resumen = $this->armarResumenAdmision($cupos, $resultados);

        return [
            'gestion' => $this->mapGestion($gestion),
            'validacion' => [
                'resultados_academicos_generados' => ResultadoAcademico::query()
                    ->where('gestion_id', $gestion->id)
                    ->exists(),
                'aprobados_academicos' => $aprobados->count(),
                'cupos_activos' => $cupos->count(),
                'cupos_totales' => (int) $cupos->sum('cupo'),
                'resultados_admision_existentes' => count($resultados),
                'publicado' => collect($resultados)->contains(fn (array $item) => $item['publicado']),
            ],
            'cupos' => $cupos->map(fn (GestionCarreraCupo $cupo) => $this->mapCupo($cupo))->values()->all(),
            'resumen' => $resumen,
            'resultados' => $resultados,
        ];
    }

    public function asignarAdmision(int $gestionId, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestion($gestionId);
        $this->validarResultadosAcademicos($gestion);
        $this->validarCuposCarrera($gestion);
        $this->validarNoPublicado($gestion);

        $this->ejecutarProcedureAdmision($gestion, $actorId);

        return $this->obtenerDetalleAdmision($gestion->id);
    }

    public function obtenerResultadosAdmision(int $gestionId): array
    {
        $gestion = $this->validarGestion($gestionId);
        $cupos = $this->consultarCupos($gestion);
        $resultados = $this->consultarResultadosAdmision($gestion);

        return [
            'gestion' => $this->mapGestion($gestion),
            'resumen' => $this->armarResumenAdmision($cupos, $resultados),
            'resultados' => $resultados,
        ];
    }

    public function validarGestion(int $gestionId): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada.', 404);
        }

        return $gestion;
    }

    public function validarResultadosAcademicos(Gestion $gestion): void
    {
        $total = ResultadoAcademico::query()
            ->where('gestion_id', $gestion->id)
            ->count();

        if ($total === 0) {
            throw new RuntimeException('No se puede asignar admision porque CU14 aun no genero resultados academicos.', 422);
        }

        $aprobados = $this->consultarAprobados($gestion);

        if ($aprobados->isEmpty()) {
            throw new RuntimeException('No se puede asignar admision porque no existen postulantes aprobados academicamente.', 422);
        }
    }

    public function validarCuposCarrera(Gestion $gestion): void
    {
        $cupos = $this->consultarCupos($gestion);

        if ($cupos->isEmpty()) {
            throw new RuntimeException('No se puede asignar admision porque no existen cupos activos por carrera en la gestion.', 422);
        }
    }

    public function validarNoPublicado(Gestion $gestion): void
    {
        $publicado = ResultadoAdmision::query()
            ->where('gestion_id', $gestion->id)
            ->where('publicado', true)
            ->exists();

        if ($publicado) {
            throw new RuntimeException('No se puede reasignar admision porque la gestion ya tiene resultados publicados.', 422);
        }
    }

    public function consultarAprobados(Gestion $gestion): Collection
    {
        return ResultadoAcademico::query()
            ->with(['postulante.persona'])
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'APROBADO')
            ->orderByDesc('promedio_general')
            ->get();
    }

    public function consultarCupos(Gestion $gestion): Collection
    {
        return GestionCarreraCupo::query()
            ->with('carrera')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ACTIVO')
            ->whereHas('carrera', fn ($query) => $query->where('estado', 'ACTIVO'))
            ->orderBy('carrera_id')
            ->get();
    }

    public function consultarResultadosAdmision(Gestion $gestion): array
    {
        return ResultadoAdmision::query()
            ->with([
                'postulante.persona',
                'postulante.resultadoAcademico',
                'carreraAdmitida',
            ])
            ->where('gestion_id', $gestion->id)
            ->orderByRaw("
                CASE estado
                    WHEN 'ADMITIDO_PRIMERA_OPCION' THEN 1
                    WHEN 'ADMITIDO_SEGUNDA_OPCION' THEN 2
                    WHEN 'APROBADO_SIN_CUPO' THEN 3
                    WHEN 'NO_ADMITIDO_REPROBACION' THEN 4
                    ELSE 5
                END
            ")
            ->orderByDesc('puntaje_admision')
            ->orderBy('postulante_id')
            ->get()
            ->map(fn (ResultadoAdmision $resultado) => $this->mapResultadoAdmision($resultado))
            ->all();
    }

    public function ejecutarProcedureAdmision(Gestion $gestion, int $actorId): void
    {
        try {
            DB::statement('CALL sp_asignar_admision_gestion(?, ?)', [$gestion->id, $actorId]);
        } catch (Throwable $exception) {
            throw new RuntimeException('No se pudo ejecutar la admision por cupos: '.$exception->getMessage(), 422);
        }
    }

    public function registrarBitacora(
        ?int $actorId,
        string $accion,
        int $gestionId,
        string $descripcion,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            $accion,
            'RESULTADO_ADMISION',
            $gestionId,
            'ADMISION',
            $descripcion,
            null,
            $datosDespues,
            $ipOrigen
        );
    }

    private function mapGestion(Gestion $gestion): array
    {
        return [
            'id' => $gestion->id,
            'codigo' => $gestion->codigo,
            'nombre' => $gestion->nombre,
            'estado' => $gestion->estado,
        ];
    }

    private function mapCupo(GestionCarreraCupo $cupo): array
    {
        return [
            'id' => $cupo->id,
            'carrera_id' => $cupo->carrera_id,
            'codigo' => $cupo->carrera?->codigo,
            'nombre' => $cupo->carrera?->nombre,
            'cupo' => (int) $cupo->cupo,
            'estado' => $cupo->estado,
        ];
    }

    private function mapResultadoAdmision(ResultadoAdmision $resultado): array
    {
        $persona = $resultado->postulante?->persona;

        return [
            'id' => $resultado->id,
            'codigo_registro' => $resultado->postulante?->codigo_registro,
            'ci' => $persona?->ci,
            'postulante' => trim(implode(' ', array_filter([
                $persona?->nombres,
                $persona?->apellido_paterno,
                $persona?->apellido_materno,
            ]))),
            'promedio' => (float) ($resultado->puntaje_admision ?? $resultado->postulante?->resultadoAcademico?->promedio_general ?? 0),
            'estado_admision' => $resultado->estado,
            'carrera_admitida' => $resultado->carreraAdmitida?->nombre,
            'opcion_admision' => $resultado->opcion_admision,
            'orden_merito' => $resultado->orden_merito,
            'publicado' => (bool) $resultado->publicado,
            'publicado_en' => optional($resultado->publicado_en)->toISOString(),
            'observacion' => $resultado->observacion,
        ];
    }

    private function armarResumenAdmision(Collection $cupos, array $resultados): array
    {
        $coleccion = collect($resultados);

        return [
            'total_resultados' => $coleccion->count(),
            'admitidos_primera' => $coleccion->where('estado_admision', 'ADMITIDO_PRIMERA_OPCION')->count(),
            'admitidos_segunda' => $coleccion->where('estado_admision', 'ADMITIDO_SEGUNDA_OPCION')->count(),
            'aprobados_sin_cupo' => $coleccion->where('estado_admision', 'APROBADO_SIN_CUPO')->count(),
            'no_admitidos' => $coleccion->where('estado_admision', 'NO_ADMITIDO_REPROBACION')->count(),
            'no_habilitados' => $coleccion->where('estado_admision', 'NO_HABILITADO')->count(),
            'cupos_totales' => (int) $cupos->sum('cupo'),
            'cupos_usados' => $coleccion->whereIn('estado_admision', [
                'ADMITIDO_PRIMERA_OPCION',
                'ADMITIDO_SEGUNDA_OPCION',
            ])->count(),
        ];
    }
}
