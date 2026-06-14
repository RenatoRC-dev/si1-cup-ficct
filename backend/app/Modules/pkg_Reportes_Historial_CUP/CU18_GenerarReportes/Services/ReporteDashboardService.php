<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services;

use App\Models\Gestion;
use App\Support\Helpers\BitacoraHelper;
use RuntimeException;

class ReporteDashboardService
{
    public function __construct(
        private readonly ReporteAdministrativoService $reporteAdministrativoService,
        private readonly ReporteAcademicoService $reporteAcademicoService
    ) {
    }

    public function obtenerDashboard(array $filtros, array $roles, ?int $actorId = null, ?string $ipOrigen = null): array
    {
        $actor = $this->resolverRol($roles);
        $dashboard = $actor === 'ADMINISTRADOR_ACADEMICO'
            ? $this->reporteAdministrativoService->obtenerDashboardOperativo($filtros)
            : $this->reporteAcademicoService->obtenerDashboardEjecutivo($filtros);

        if ($actorId) {
            $this->registrarBitacora(
                $actorId,
                'Dashboard de reportes consultado.',
                $dashboard['gestion']['id'],
                ['tipo_dashboard' => $dashboard['tipo_dashboard']],
                $ipOrigen
            );
        }

        return $dashboard;
    }

    public function listarCatalogos(array $filtros, array $roles): array
    {
        $this->resolverRol($roles);
        $gestion = $this->resolverGestion($filtros['gestion_id'] ?? null);

        return [
            'gestion_actual' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
            ],
            'gestiones' => Gestion::query()
                ->orderByDesc('fecha_inicio')
                ->get(['id', 'codigo', 'nombre', 'estado']),
            'carreras' => \App\Models\Carrera::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre']),
            'grupos' => \App\Models\Grupo::query()
                ->where('gestion_id', $gestion->id)
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre']),
            'materias' => \App\Models\GestionMateria::query()
                ->with('materia')
                ->where('gestion_id', $gestion->id)
                ->where('estado', 'ACTIVO')
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->materia_id,
                    'codigo' => $item->materia?->codigo,
                    'nombre' => $item->materia?->nombre,
                ])
                ->values(),
            'turnos' => \App\Models\Turno::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'bloques_horarios' => \App\Models\BloqueHorario::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('hora_inicio')
                ->get(['id', 'turno_id', 'nombre']),
            'sexos' => [
                ['value' => 'F', 'label' => 'Femenino'],
                ['value' => 'M', 'label' => 'Masculino'],
            ],
            'dias_semana' => [
                ['value' => 'LUNES', 'label' => 'Lunes'],
                ['value' => 'MARTES', 'label' => 'Martes'],
                ['value' => 'MIERCOLES', 'label' => 'Miercoles'],
                ['value' => 'JUEVES', 'label' => 'Jueves'],
                ['value' => 'VIERNES', 'label' => 'Viernes'],
                ['value' => 'SABADO', 'label' => 'Sabado'],
            ],
            'ciudades' => \App\Models\Ciudad::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'reportes_operativos' => [
                'resumen_operativo',
                'aulas_libres',
                'ocupacion_grupos',
                'pagos_requisitos',
                'notas_faltantes',
            ],
            'reportes_academicos' => [
                'ranking_postulantes',
                'rendimiento_materia',
                'admision_carrera',
                'aprobados_sin_cupo',
                'demanda_carrera',
                'genero_procedencia',
                'admitidos_procedencia',
                'embudo_cup',
            ],
        ];
    }

    public function resolverRol(array $roles): string
    {
        if (in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            return 'ADMINISTRADOR_ACADEMICO';
        }

        if (in_array('AUTORIDAD_ACADEMICA', $roles, true)) {
            return 'AUTORIDAD_ACADEMICA';
        }

        throw new RuntimeException('No tiene permisos para acceder a reportes e historial CUP.', 403);
    }

    public function registrarBitacora(
        int $actorId,
        string $descripcion,
        ?int $gestionId = null,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            'CONSULTAR',
            'REPORTE',
            $gestionId,
            'REPORTES_HISTORIAL',
            $descripcion,
            null,
            $datosDespues,
            $ipOrigen
        );
    }

    private function resolverGestion(?int $gestionId): Gestion
    {
        $query = Gestion::query()->orderByDesc('fecha_inicio')->orderByDesc('id');
        $gestion = $gestionId ? Gestion::query()->find($gestionId) : $query->first();

        if (! $gestion) {
            throw new RuntimeException('No se encontro una gestion disponible para reportes.', 404);
        }

        return $gestion;
    }
}
