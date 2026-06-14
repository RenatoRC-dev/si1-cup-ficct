<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU20_ConsultarHistorialGestiones\Services;

use App\Models\Gestion;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteAcademicoService;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteDashboardService;
use RuntimeException;

class HistorialGestionService
{
    public function __construct(
        private readonly ReporteAcademicoService $reporteAcademicoService,
        private readonly ReporteDashboardService $reporteDashboardService
    ) {
    }

    public function listarGestiones(array $roles): array
    {
        $this->reporteDashboardService->resolverRol($roles);

        return Gestion::query()
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(function (Gestion $gestion) {
                $resumen = $this->reporteAcademicoService->obtenerResumenHistorico($gestion->id);

                return [
                    'id' => $gestion->id,
                    'codigo' => $gestion->codigo,
                    'nombre' => $gestion->nombre,
                    'estado' => $gestion->estado,
                    'inscritos' => $resumen['inscritos'],
                    'habilitados' => $resumen['habilitados'],
                    'aprobados' => $resumen['aprobados'],
                    'admitidos' => $resumen['admitidos'],
                    'promedio_general' => $resumen['promedio_general'],
                ];
            })
            ->all();
    }

    public function obtenerDetalleGestion(int $gestionId, array $roles, ?int $actorId = null, ?string $ipOrigen = null): array
    {
        $this->reporteDashboardService->resolverRol($roles);
        $gestion = $this->buscarGestion($gestionId);
        $detalle = $this->reporteAcademicoService->obtenerResumenHistorico($gestion->id);

        if ($actorId) {
            $this->reporteDashboardService->registrarBitacora(
                $actorId,
                'Historial de gestion consultado.',
                $gestion->id,
                null,
                $ipOrigen
            );
        }

        return $detalle;
    }

    public function compararGestiones(array $data, array $roles, ?int $actorId = null, ?string $ipOrigen = null): array
    {
        $this->reporteDashboardService->resolverRol($roles);

        $gestiones = $data['gestiones'] ?? [];

        if (count($gestiones) < 2) {
            throw new RuntimeException('Debe seleccionar al menos dos gestiones para comparar.', 422);
        }

        $filtros = array_filter([
            'carrera_id' => $data['carrera_id'] ?? null,
            'materia_id' => $data['materia_id'] ?? null,
        ], fn ($valor) => $valor !== null && $valor !== '');

        $comparacion = collect($gestiones)
            ->map(function ($gestionId) use ($filtros) {
                $gestion = $this->buscarGestion((int) $gestionId);
                $detalle = $this->reporteAcademicoService->obtenerResumenHistorico($gestion->id, $filtros);

                return [
                    'id' => $gestion->id,
                    'gestion' => $gestion->codigo.' - '.$gestion->nombre,
                    'inscritos' => $detalle['inscritos'],
                    'habilitados' => $detalle['habilitados'],
                    'aprobados' => $detalle['aprobados'],
                    'reprobados' => $detalle['reprobados'],
                    'admitidos' => $detalle['admitidos'],
                    'aprobados_sin_cupo' => $detalle['aprobados_sin_cupo'],
                    'cupos_ofertados' => $detalle['cupos_ofertados'],
                    'cupos_usados' => $detalle['cupos_usados'],
                    'promedio_general' => $detalle['promedio_general'],
                    'demanda_por_carrera' => $detalle['demanda_por_carrera'],
                    'rendimiento_por_materia' => $detalle['rendimiento_por_materia'],
                ];
            })
            ->values();

        if ($actorId) {
            $this->reporteDashboardService->registrarBitacora(
                $actorId,
                'Comparativo historico de gestiones consultado.',
                null,
                ['gestiones' => $gestiones],
                $ipOrigen
            );
        }

        return [
            'gestiones' => $comparacion->all(),
            'tabla_comparativa' => $comparacion->map(fn ($item) => collect($item)->except([
                'demanda_por_carrera',
                'rendimiento_por_materia',
            ])->all())->all(),
            'graficos' => [
                'demanda_por_carrera' => $comparacion->map(fn ($item) => [
                    'gestion' => $item['gestion'],
                    'filas' => $item['demanda_por_carrera'],
                ])->all(),
                'rendimiento_por_materia' => $comparacion->map(fn ($item) => [
                    'gestion' => $item['gestion'],
                    'filas' => $item['rendimiento_por_materia'],
                ])->all(),
            ],
        ];
    }

    private function buscarGestion(int $gestionId): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada para historial.', 404);
        }

        return $gestion;
    }
}
