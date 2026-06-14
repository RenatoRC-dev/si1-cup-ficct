<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services;

use App\Models\Carrera;
use App\Models\Gestion;
use App\Models\Materia;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReporteDinamicoService
{
    public function __construct(
        private readonly ReporteAcademicoService $reporteAcademicoService,
        private readonly ReporteAdministrativoService $reporteAdministrativoService
    ) {
    }

    public function consultar(array $data): array
    {
        // Este motor se reutilizara luego para CU19 cuando Groq convierta voz a texto.
        $gestion = $this->resolverGestion($data['gestion_id'] ?? null);
        $normalizado = $this->normalizarTexto((string) $data['consulta']);
        $filtros = $this->detectarFiltros($gestion, $normalizado, $data);
        $intencion = $this->detectarIntencion($normalizado, $filtros);

        if (! $intencion) {
            throw new RuntimeException('No se reconocio la consulta. Pruebe con ranking, aprobados, reprobados, aulas libres, cupos o demanda por carrera.', 422);
        }

        return match ($intencion) {
            'ranking_mejores' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Top de estudiantes con mejor nota.',
                ['codigo_registro', 'postulante', 'grupo', 'promedio_general', 'estado_academico'],
                $this->reporteAcademicoService->consultarRankingPostulantes(
                    $gestion,
                    $filtros,
                    $filtros['limit'] ?? 3,
                    'desc'
                )->map(fn ($item) => collect($item)->only([
                    'codigo_registro',
                    'postulante',
                    'grupo',
                    'promedio_general',
                    'estado_academico',
                ])->all())->all()
            ),
            'ranking_peores' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Top de estudiantes con menor nota.',
                ['codigo_registro', 'postulante', 'grupo', 'promedio_general', 'estado_academico'],
                $this->reporteAcademicoService->consultarRankingPostulantes(
                    $gestion,
                    $filtros,
                    $filtros['limit'] ?? 5,
                    'asc'
                )->map(fn ($item) => collect($item)->only([
                    'codigo_registro',
                    'postulante',
                    'grupo',
                    'promedio_general',
                    'estado_academico',
                ])->all())->all()
            ),
            'reprobados_por_genero' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros + ['estado' => 'REPROBADO'],
                'Listado de reprobados segun el genero solicitado.',
                ['codigo_registro', 'postulante', 'sexo', 'promedio_general', 'estado_academico'],
                $this->reporteAcademicoService->consultarRankingPostulantes(
                    $gestion,
                    $filtros + ['estado' => 'REPROBADO'],
                    $filtros['limit'] ?? 20,
                    'asc'
                )->map(fn ($item) => collect($item)->only([
                    'codigo_registro',
                    'postulante',
                    'sexo',
                    'promedio_general',
                    'estado_academico',
                ])->all())->all()
            ),
            'aprobados_por_materia' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Resumen de aprobados por la materia consultada.',
                ['materia', 'promedio_materia', 'aprobados', 'reprobados'],
                $this->reporteAcademicoService->consultarRendimientoMateria(
                    $gestion,
                    $filtros,
                    10
                )->map(fn ($item) => collect($item)->only([
                    'materia',
                    'promedio_materia',
                    'aprobados',
                    'reprobados',
                ])->all())->all()
            ),
            'admitidos_opcion' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Admitidos filtrados por opcion de admision.',
                ['carrera', 'cupos_ofertados', 'admitidos_primera', 'admitidos_segunda', 'cupos_usados'],
                $this->filtrarAdmisionPorOpcion(
                    $this->reporteAcademicoService->consultarAdmisionCarrera($gestion, $filtros)->all(),
                    $filtros['opcion_admision'] ?? 1
                )
            ),
            'aprobados_sin_cupo' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Postulantes aprobados que no alcanzaron cupo.',
                ['codigo_registro', 'postulante', 'promedio_general', 'carrera_primera', 'carrera_segunda'],
                $this->reporteAcademicoService->consultarAprobadosSinCupo(
                    $gestion,
                    $filtros,
                    $filtros['limit'] ?? 20
                )->map(fn ($item) => collect($item)->only([
                    'codigo_registro',
                    'postulante',
                    'promedio_general',
                    'carrera_primera',
                    'carrera_segunda',
                ])->all())->all()
            ),
            'admitidos_por_procedencia' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Resumen de admitidos por procedencia.',
                ['procedencia', 'femenino', 'masculino', 'total_admitidos'],
                $this->reporteAcademicoService->consultarAdmitidosPorProcedencia($gestion, $filtros, $filtros['limit'] ?? 20)->all()
            ),
            'aulas_libres' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Disponibilidad de aulas para los filtros solicitados.',
                ['dia_semana', 'turno', 'bloque', 'aulas_libres', 'detalle'],
                array_slice($this->reporteAdministrativoService->consultarAulasLibres($gestion, $filtros)->all(), 0, (int) ($filtros['limit'] ?? 20))
            ),
            'docentes_mas_grupos' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Docentes con mayor carga de grupos.',
                ['docente', 'grupos_asignados', 'materias_asignadas'],
                array_slice($this->reporteAdministrativoService->consultarDocentesAsignaciones($gestion, $filtros)->all(), 0, (int) ($filtros['limit'] ?? 10))
            ),
            'demanda_carrera' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Carreras con mayor demanda en la gestion.',
                ['carrera', 'primera_opcion', 'segunda_opcion', 'demanda_total'],
                $this->reporteAcademicoService->consultarDemandaCarrera($gestion, $filtros, $filtros['limit'] ?? 10)->all()
            ),
            'promedio_materia' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Promedio general por materia.',
                ['materia', 'promedio_materia', 'aprobados', 'reprobados'],
                $this->reporteAcademicoService->consultarRendimientoMateria($gestion, $filtros, $filtros['limit'] ?? 10)->all()
            ),
            'ocupacion_cupos' => $this->responderTabla(
                $data['consulta'],
                $intencion,
                $filtros,
                'Ocupacion de cupos por carrera.',
                ['carrera', 'cupos_ofertados', 'cupos_usados', 'ocupacion_cupos'],
                $this->reporteAcademicoService->consultarAdmisionCarrera($gestion, $filtros, $filtros['limit'] ?? 10)
                    ->map(fn ($item) => collect($item)->only([
                        'carrera',
                        'cupos_ofertados',
                        'cupos_usados',
                        'ocupacion_cupos',
                    ])->all())
                    ->all()
            ),
            default => throw new RuntimeException('No se reconocio la consulta. Pruebe con ranking, aprobados, reprobados, aulas libres, cupos o demanda por carrera.', 422),
        };
    }

    private function detectarIntencion(string $consulta, array $filtros): ?string
    {
        return match (true) {
            str_contains($consulta, 'mejor nota') || str_contains($consulta, 'mejores') => 'ranking_mejores',
            str_contains($consulta, 'peor nota') || str_contains($consulta, 'peores') => 'ranking_peores',
            str_contains($consulta, 'reprobad') && ($filtros['sexo'] ?? null) => 'reprobados_por_genero',
            str_contains($consulta, 'aprobados') && ! empty($filtros['materia_id']) => 'aprobados_por_materia',
            str_contains($consulta, 'admitidos') && ! empty($filtros['opcion_admision']) => 'admitidos_opcion',
            str_contains($consulta, 'sin cupo') => 'aprobados_sin_cupo',
            (str_contains($consulta, 'admitidos') && (str_contains($consulta, 'provincia') || str_contains($consulta, 'ciudad')))
                || str_contains($consulta, 'admitidos provincia')
                || str_contains($consulta, 'provincia admitidos') => 'admitidos_por_procedencia',
            str_contains($consulta, 'aulas libres') || str_contains($consulta, 'aulas disponibles') => 'aulas_libres',
            str_contains($consulta, 'docentes') && str_contains($consulta, 'grupos') => 'docentes_mas_grupos',
            (str_contains($consulta, 'carreras') && str_contains($consulta, 'demanda'))
                || str_contains($consulta, 'mas demanda')
                || str_contains($consulta, 'mayor demanda') => 'demanda_carrera',
            str_contains($consulta, 'promedio por materia') => 'promedio_materia',
            (str_contains($consulta, 'ocupacion') && str_contains($consulta, 'cupos'))
                || str_contains($consulta, 'cupos ocupados') => 'ocupacion_cupos',
            default => null,
        };
    }

    private function detectarFiltros(Gestion $gestion, string $consulta, array $data): array
    {
        $filtros = array_filter([
            'gestion_id' => $gestion->id,
            'carrera_id' => $data['carrera_id'] ?? null,
            'grupo_id' => $data['grupo_id'] ?? null,
            'materia_id' => $data['materia_id'] ?? null,
            'sexo' => $data['sexo'] ?? null,
            'ciudad_id' => $data['ciudad_id'] ?? null,
            'estado' => $data['estado'] ?? null,
            'dia_semana' => $data['dia_semana'] ?? null,
            'turno_id' => $data['turno_id'] ?? null,
            'bloque_horario_id' => $data['bloque_horario_id'] ?? null,
            'limit' => $data['limit'] ?? $this->detectarCantidad($consulta),
        ], fn ($valor) => $valor !== null && $valor !== '');

        if (! isset($filtros['sexo'])) {
            if (str_contains($consulta, 'femenin') || str_contains($consulta, 'mujer')) {
                $filtros['sexo'] = 'F';
            } elseif (str_contains($consulta, 'masculin') || str_contains($consulta, 'hombre')) {
                $filtros['sexo'] = 'M';
            }
        }

        if (str_contains($consulta, 'primera opcion')) {
            $filtros['opcion_admision'] = 1;
        }

        if (str_contains($consulta, 'segunda opcion')) {
            $filtros['opcion_admision'] = 2;
        }

        if (! isset($filtros['materia_id'])) {
            $materia = Materia::query()->where('estado', 'ACTIVO')->get(['id', 'nombre', 'codigo'])->first(function (Materia $item) use ($consulta) {
                return str_contains($consulta, $this->normalizarTexto($item->nombre))
                    || str_contains($consulta, $this->normalizarTexto((string) $item->codigo));
            });

            if ($materia) {
                $filtros['materia_id'] = $materia->id;
            }
        }

        if (! isset($filtros['carrera_id'])) {
            $carrera = Carrera::query()->where('estado', 'ACTIVO')->get(['id', 'nombre', 'codigo'])->first(function (Carrera $item) use ($consulta) {
                return str_contains($consulta, $this->normalizarTexto($item->nombre))
                    || str_contains($consulta, $this->normalizarTexto((string) $item->codigo));
            });

            if ($carrera) {
                $filtros['carrera_id'] = $carrera->id;
            }
        }

        if (! isset($filtros['ciudad_id']) && (str_contains($consulta, 'provincia') || str_contains($consulta, 'ciudad'))) {
            $ciudad = DB::table('CIUDAD')->get(['id', 'nombre'])->first(function ($item) use ($consulta) {
                return str_contains($consulta, $this->normalizarTexto((string) $item->nombre));
            });

            if ($ciudad) {
                $filtros['ciudad_id'] = $ciudad->id;
                $filtros['agrupar_por_ciudad'] = true;
            }
        }

        if (str_contains($consulta, 'provincia')) {
            $filtros['procedencia_tipo'] = 'PROVINCIA';
        }

        if (str_contains($consulta, 'ciudad')) {
            $filtros['procedencia_tipo'] = 'CIUDAD';
            $filtros['agrupar_por_ciudad'] = true;
        }

        return $filtros;
    }

    private function detectarCantidad(string $consulta): int
    {
        if (preg_match('/\b(\d+)\b/', $consulta, $matches)) {
            return max(1, min((int) $matches[1], 50));
        }

        return 10;
    }

    private function responderTabla(
        string $consultaOriginal,
        string $intencion,
        array $filtros,
        string $resumen,
        array $columnas,
        array $filas
    ): array {
        return [
            'consulta_original' => $consultaOriginal,
            'intencion' => $intencion,
            'filtros_detectados' => $filtros,
            'resumen' => $resumen,
            'columnas' => $columnas,
            'filas' => $filas,
            'total' => count($filas),
        ];
    }

    private function filtrarAdmisionPorOpcion(array $filas, int $opcion): array
    {
        return array_map(function ($fila) use ($opcion) {
            return [
                'carrera' => $fila['carrera'],
                'cupos_ofertados' => $fila['cupos_ofertados'],
                'admitidos_primera' => $opcion === 1 ? $fila['admitidos_primera'] : 0,
                'admitidos_segunda' => $opcion === 2 ? $fila['admitidos_segunda'] : 0,
                'cupos_usados' => $opcion === 1 ? $fila['admitidos_primera'] : $fila['admitidos_segunda'],
            ];
        }, $filas);
    }

    private function resolverGestion(?int $gestionId): Gestion
    {
        $query = Gestion::query()->orderByDesc('fecha_inicio')->orderByDesc('id');
        $gestion = $gestionId ? Gestion::query()->find($gestionId) : $query->first();

        if (! $gestion) {
            throw new RuntimeException('No se encontro una gestion disponible para el reporte.', 404);
        }

        return $gestion;
    }

    private function normalizarTexto(string $texto): string
    {
        $valor = mb_strtolower(trim($texto));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $valor);

        if ($ascii !== false) {
            $valor = $ascii;
        }

        return preg_replace('/\s+/', ' ', $valor) ?? $valor;
    }
}
