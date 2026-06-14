<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services;

use App\Models\Gestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReporteAcademicoService
{
    public function obtenerDashboardEjecutivo(array $filtros = []): array
    {
        $gestion = $this->resolverGestion($filtros['gestion_id'] ?? null);
        $embudo = $this->consultarEmbudoCup($gestion, $filtros);
        $demanda = $this->consultarDemandaCarrera($gestion, $filtros, 10);
        $ocupacion = $this->consultarAdmisionCarrera($gestion, $filtros, 10);
        $rendimiento = $this->consultarRendimientoMateria($gestion, $filtros, 10);
        $genero = $this->consultarDistribucionGenero($gestion, $filtros);
        $procedencia = $this->consultarDistribucionProcedencia($gestion, $filtros);
        $admisionFinal = $this->consultarAdmisionFinal($gestion, $filtros);
        $comparativo = $this->consultarComparativoResumido($filtros);

        $totalInscritos = $embudo->firstWhere('etapa', 'Inscritos')['total'] ?? 0;
        $totalHabilitados = $embudo->firstWhere('etapa', 'Habilitados')['total'] ?? 0;
        $totalAprobados = $embudo->firstWhere('etapa', 'Aprobados')['total'] ?? 0;
        $totalAdmitidos = $embudo->firstWhere('etapa', 'Admitidos')['total'] ?? 0;
        $totalPublicados = $embudo->firstWhere('etapa', 'Publicados')['total'] ?? 0;
        $totalReprobados = DB::table('RESULTADO_ACADEMICO as ra')
            ->join('POSTULANTE as p', 'p.id', '=', 'ra.postulante_id')
            ->where('ra.gestion_id', $gestion->id)
            ->where('ra.estado', 'REPROBADO')
            ->when(! empty($filtros['carrera_id']), function ($query) use ($filtros) {
                $carreraId = (int) $filtros['carrera_id'];
                $query->where(function ($subQuery) use ($carreraId) {
                    $subQuery->where('p.carrera_primera_id', $carreraId)
                        ->orWhere('p.carrera_segunda_id', $carreraId);
                });
            })
            ->count();
        $promedioGeneral = (float) (DB::table('RESULTADO_ACADEMICO as ra')
            ->join('POSTULANTE as p', 'p.id', '=', 'ra.postulante_id')
            ->where('ra.gestion_id', $gestion->id)
            ->when(! empty($filtros['carrera_id']), function ($query) use ($filtros) {
                $carreraId = (int) $filtros['carrera_id'];
                $query->where(function ($subQuery) use ($carreraId) {
                    $subQuery->where('p.carrera_primera_id', $carreraId)
                        ->orWhere('p.carrera_segunda_id', $carreraId);
                });
            })
            ->avg('ra.promedio_general') ?: 0);
        $cuposOfertados = (int) DB::table('GESTION_CARRERA_CUPO as gcc')
            ->where('gcc.gestion_id', $gestion->id)
            ->where('gcc.estado', 'ACTIVO')
            ->sum('gcc.cupo');
        $cuposUsados = (int) DB::table('RESULTADO_ADMISION as rd')
            ->where('rd.gestion_id', $gestion->id)
            ->whereIn('rd.estado', ['ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION'])
            ->count();
        $carreraMasDemandada = $demanda->first();
        $carreraMayorOcupacion = $ocupacion->sortByDesc('ocupacion_cupos')->first();
        $materiaMejor = $rendimiento->sortByDesc('promedio_materia')->first();
        $materiaMenor = $rendimiento->sortBy('promedio_materia')->first();
        $admitidosPrimera = DB::table('RESULTADO_ADMISION')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ADMITIDO_PRIMERA_OPCION')
            ->count();
        $admitidosSegunda = DB::table('RESULTADO_ADMISION')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ADMITIDO_SEGUNDA_OPCION')
            ->count();
        $aprobadosSinCupo = DB::table('RESULTADO_ADMISION')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'APROBADO_SIN_CUPO')
            ->count();
        $noAdmitidos = DB::table('RESULTADO_ADMISION')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'NO_ADMITIDO_REPROBACION')
            ->count();

        return [
            'actor' => 'AUTORIDAD_ACADEMICA',
            'tipo_dashboard' => 'ejecutivo',
            'gestion' => $this->mapGestion($gestion),
            'kpis' => [
                'total_inscritos' => $totalInscritos,
                'total_habilitados' => $totalHabilitados,
                'tasa_habilitacion' => $this->calcularPorcentaje($totalHabilitados, $totalInscritos),
                'total_aprobados' => $totalAprobados,
                'tasa_aprobacion' => $this->calcularPorcentaje($totalAprobados, $totalHabilitados),
                'total_reprobados' => $totalReprobados,
                'promedio_general_cup' => round($promedioGeneral, 2),
                'total_admitidos' => $totalAdmitidos,
                'admitidos_primera' => $admitidosPrimera,
                'admitidos_segunda' => $admitidosSegunda,
                'aprobados_sin_cupo' => $aprobadosSinCupo,
                'no_admitidos' => $noAdmitidos,
                'cupos_ofertados' => $cuposOfertados,
                'cupos_usados' => $cuposUsados,
                'porcentaje_ocupacion_cupos' => $this->calcularPorcentaje($cuposUsados, $cuposOfertados),
                'carrera_mas_demandada' => $carreraMasDemandada['carrera'] ?? 'Sin datos',
                'carrera_mayor_ocupacion' => $carreraMayorOcupacion['carrera'] ?? 'Sin datos',
                'materia_mejor_rendimiento' => $materiaMejor['materia'] ?? 'Sin datos',
                'materia_menor_rendimiento' => $materiaMenor['materia'] ?? 'Sin datos',
                'distribucion_genero' => $genero->all(),
                'distribucion_localidad' => $procedencia->all(),
            ],
            'secciones' => [
                'embudo_cup' => $embudo->all(),
                'demanda_por_carrera' => $demanda->all(),
                'ocupacion_cupos' => $ocupacion->all(),
                'rendimiento_por_materia' => $rendimiento->all(),
                'admision_final' => $admisionFinal->all(),
                'genero_y_procedencia' => [
                    'genero' => $genero->all(),
                    'procedencia' => $procedencia->all(),
                ],
                'comparativo_resumido' => $comparativo,
                'publicados' => $totalPublicados,
            ],
        ];
    }

    public function generarReporte(string $tipoReporte, array $filtros = []): array
    {
        $gestion = $this->resolverGestion($filtros['gestion_id'] ?? null);

        return match ($tipoReporte) {
            'ranking_postulantes' => $this->armarReporte(
                $gestion,
                'ranking_postulantes',
                'Ranking de postulantes',
                [
                    ['key' => 'codigo_registro', 'label' => 'Codigo'],
                    ['key' => 'postulante', 'label' => 'Postulante'],
                    ['key' => 'sexo', 'label' => 'Sexo'],
                    ['key' => 'grupo', 'label' => 'Grupo'],
                    ['key' => 'promedio_general', 'label' => 'Promedio'],
                    ['key' => 'estado_academico', 'label' => 'Estado academico'],
                    ['key' => 'estado_admision', 'label' => 'Estado admision'],
                ],
                $this->consultarRankingPostulantes($gestion, $filtros)->all(),
                ['total_postulantes' => $this->consultarRankingPostulantes($gestion, $filtros)->count()]
            ),
            'rendimiento_materia' => $this->armarReporte(
                $gestion,
                'rendimiento_materia',
                'Rendimiento por materia',
                [
                    ['key' => 'materia', 'label' => 'Materia'],
                    ['key' => 'promedio_materia', 'label' => 'Promedio'],
                    ['key' => 'aprobados', 'label' => 'Aprobados'],
                    ['key' => 'reprobados', 'label' => 'Reprobados'],
                ],
                $this->consultarRendimientoMateria($gestion, $filtros)->all(),
                ['materias' => $this->consultarRendimientoMateria($gestion, $filtros)->count()]
            ),
            'admision_carrera' => $this->armarReporte(
                $gestion,
                'admision_carrera',
                'Resultados de admision por carrera',
                [
                    ['key' => 'carrera', 'label' => 'Carrera'],
                    ['key' => 'cupos_ofertados', 'label' => 'Cupos'],
                    ['key' => 'admitidos_primera', 'label' => 'Primera opcion'],
                    ['key' => 'admitidos_segunda', 'label' => 'Segunda opcion'],
                    ['key' => 'aprobados_sin_cupo', 'label' => 'Sin cupo'],
                    ['key' => 'cupos_usados', 'label' => 'Cupos usados'],
                    ['key' => 'ocupacion_cupos', 'label' => 'Ocupacion %'],
                ],
                $this->consultarAdmisionCarrera($gestion, $filtros)->all(),
                ['carreras' => $this->consultarAdmisionCarrera($gestion, $filtros)->count()]
            ),
            'aprobados_sin_cupo' => $this->armarReporte(
                $gestion,
                'aprobados_sin_cupo',
                'Postulantes aprobados sin cupo',
                [
                    ['key' => 'codigo_registro', 'label' => 'Codigo'],
                    ['key' => 'postulante', 'label' => 'Postulante'],
                    ['key' => 'promedio_general', 'label' => 'Promedio'],
                    ['key' => 'carrera_primera', 'label' => 'Primera opcion'],
                    ['key' => 'carrera_segunda', 'label' => 'Segunda opcion'],
                    ['key' => 'observacion', 'label' => 'Observacion'],
                ],
                $this->consultarAprobadosSinCupo($gestion, $filtros)->all(),
                ['postulantes' => $this->consultarAprobadosSinCupo($gestion, $filtros)->count()]
            ),
            'demanda_carrera' => $this->armarReporte(
                $gestion,
                'demanda_carrera',
                'Demanda por carrera',
                [
                    ['key' => 'carrera', 'label' => 'Carrera'],
                    ['key' => 'primera_opcion', 'label' => 'Primera opcion'],
                    ['key' => 'segunda_opcion', 'label' => 'Segunda opcion'],
                    ['key' => 'demanda_total', 'label' => 'Demanda total'],
                ],
                $this->consultarDemandaCarrera($gestion, $filtros)->all(),
                ['carreras' => $this->consultarDemandaCarrera($gestion, $filtros)->count()]
            ),
            'genero_procedencia' => $this->armarReporte(
                $gestion,
                'genero_procedencia',
                'Genero y procedencia',
                [
                    ['key' => 'procedencia', 'label' => 'Procedencia'],
                    ['key' => 'femenino', 'label' => 'Femenino'],
                    ['key' => 'masculino', 'label' => 'Masculino'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
                $this->consultarGeneroProcedencia($gestion, $filtros)->all(),
                ['registros' => $this->consultarGeneroProcedencia($gestion, $filtros)->count()]
            ),
            'admitidos_procedencia' => $this->armarReporte(
                $gestion,
                'admitidos_procedencia',
                'Admitidos por procedencia',
                [
                    ['key' => 'procedencia', 'label' => 'Procedencia'],
                    ['key' => 'femenino', 'label' => 'Femenino'],
                    ['key' => 'masculino', 'label' => 'Masculino'],
                    ['key' => 'total_admitidos', 'label' => 'Total admitidos'],
                ],
                $this->consultarAdmitidosPorProcedencia($gestion, $filtros)->all(),
                ['registros' => $this->consultarAdmitidosPorProcedencia($gestion, $filtros)->count()]
            ),
            'embudo_cup' => $this->armarReporte(
                $gestion,
                'embudo_cup',
                'Embudo general del CUP',
                [
                    ['key' => 'etapa', 'label' => 'Etapa'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
                $this->consultarEmbudoCup($gestion, $filtros)->all(),
                ['etapas' => 5]
            ),
            default => throw new RuntimeException('Tipo de reporte academico no reconocido.', 422),
        };
    }

    public function obtenerResumenHistorico(int $gestionId, array $filtros = []): array
    {
        $gestion = $this->resolverGestion($gestionId);
        $embudo = $this->consultarEmbudoCup($gestion, $filtros);

        return [
            'gestion' => $this->mapGestion($gestion),
            'inscritos' => $embudo->firstWhere('etapa', 'Inscritos')['total'] ?? 0,
            'habilitados' => $embudo->firstWhere('etapa', 'Habilitados')['total'] ?? 0,
            'aprobados' => $embudo->firstWhere('etapa', 'Aprobados')['total'] ?? 0,
            'reprobados' => DB::table('RESULTADO_ACADEMICO')
                ->where('gestion_id', $gestion->id)
                ->where('estado', 'REPROBADO')
                ->count(),
            'admitidos' => $embudo->firstWhere('etapa', 'Admitidos')['total'] ?? 0,
            'aprobados_sin_cupo' => DB::table('RESULTADO_ADMISION')
                ->where('gestion_id', $gestion->id)
                ->where('estado', 'APROBADO_SIN_CUPO')
                ->count(),
            'cupos_ofertados' => (int) DB::table('GESTION_CARRERA_CUPO')
                ->where('gestion_id', $gestion->id)
                ->where('estado', 'ACTIVO')
                ->sum('cupo'),
            'cupos_usados' => DB::table('RESULTADO_ADMISION')
                ->where('gestion_id', $gestion->id)
                ->whereIn('estado', ['ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION'])
                ->count(),
            'promedio_general' => round((float) (DB::table('RESULTADO_ACADEMICO')
                ->where('gestion_id', $gestion->id)
                ->avg('promedio_general') ?: 0), 2),
            'demanda_por_carrera' => $this->consultarDemandaCarrera($gestion, $filtros)->all(),
            'rendimiento_por_materia' => $this->consultarRendimientoMateria($gestion, $filtros)->all(),
        ];
    }

    public function consultarRankingPostulantes(Gestion $gestion, array $filtros = [], ?int $limit = null, string $direccion = 'desc'): Collection
    {
        $rows = DB::table('RESULTADO_ACADEMICO as ra')
            ->join('POSTULANTE as p', 'p.id', '=', 'ra.postulante_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
            ->leftJoin('GRUPO as g', 'g.id', '=', 'gp.grupo_id')
            ->leftJoin('RESULTADO_ADMISION as rd', function ($join) use ($gestion) {
                $join->on('rd.postulante_id', '=', 'p.id')
                    ->where('rd.gestion_id', '=', $gestion->id);
            })
            ->where('ra.gestion_id', $gestion->id)
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('g.id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['estado']), fn ($query) => $query->where('ra.estado', (string) $filtros['estado']))
            ->when(! empty($filtros['carrera_id']), function ($query) use ($filtros) {
                $carreraId = (int) $filtros['carrera_id'];
                $query->where(function ($subQuery) use ($carreraId) {
                    $subQuery->where('p.carrera_primera_id', $carreraId)
                        ->orWhere('p.carrera_segunda_id', $carreraId)
                        ->orWhere('rd.carrera_admitida_id', $carreraId);
                });
            })
            ->select([
                'p.id',
                'p.codigo_registro',
                DB::raw("TRIM(CONCAT(COALESCE(pe.nombres, ''), ' ', COALESCE(pe.apellido_paterno, ''), ' ', COALESCE(pe.apellido_materno, ''))) as postulante"),
                'pe.sexo',
                'g.nombre as grupo',
                DB::raw('ROUND(COALESCE(ra.promedio_general, 0), 2) as promedio_general'),
                'ra.estado as estado_academico',
                'rd.estado as estado_admision',
            ])
            ->orderBy('ra.promedio_general', $direccion === 'asc' ? 'asc' : 'desc')
            ->orderBy('postulante')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();

        return $rows->map(fn ($row) => [
            'id' => $row->id,
            'codigo_registro' => $row->codigo_registro,
            'postulante' => $row->postulante,
            'sexo' => $row->sexo,
            'grupo' => $row->grupo,
            'promedio_general' => (float) $row->promedio_general,
            'estado_academico' => $row->estado_academico,
            'estado_admision' => $row->estado_admision,
        ]);
    }

    public function consultarRendimientoMateria(Gestion $gestion, array $filtros = [], ?int $limit = null): Collection
    {
        return DB::table('RESULTADO_MATERIA as rm')
            ->join('GESTION_MATERIA as gm', 'gm.id', '=', 'rm.gestion_materia_id')
            ->join('MATERIA as m', 'm.id', '=', 'gm.materia_id')
            ->join('POSTULANTE as p', 'p.id', '=', 'rm.postulante_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->where('rm.gestion_id', $gestion->id)
            ->when(! empty($filtros['materia_id']), fn ($query) => $query->where('m.id', (int) $filtros['materia_id']))
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('p.ciudad_id', (int) $filtros['ciudad_id']))
            ->groupBy('m.id', 'm.nombre')
            ->select([
                'm.id',
                'm.nombre as materia',
                DB::raw('ROUND(AVG(COALESCE(rm.promedio_materia, 0)), 2) as promedio_materia'),
                DB::raw("SUM(CASE WHEN rm.estado = 'APROBADO' THEN 1 ELSE 0 END) as aprobados"),
                DB::raw("SUM(CASE WHEN rm.estado = 'REPROBADO' THEN 1 ELSE 0 END) as reprobados"),
            ])
            ->orderByDesc('promedio_materia')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'materia' => $row->materia,
                'promedio_materia' => (float) $row->promedio_materia,
                'aprobados' => (int) $row->aprobados,
                'reprobados' => (int) $row->reprobados,
            ]);
    }

    public function consultarAdmisionCarrera(Gestion $gestion, array $filtros = [], ?int $limit = null): Collection
    {
        $rows = DB::table('GESTION_CARRERA_CUPO as gcc')
            ->join('CARRERA as c', 'c.id', '=', 'gcc.carrera_id')
            ->leftJoin('RESULTADO_ADMISION as rd', function ($join) use ($gestion) {
                $join->on('rd.carrera_admitida_id', '=', 'c.id')
                    ->where('rd.gestion_id', '=', $gestion->id);
            })
            ->where('gcc.gestion_id', $gestion->id)
            ->where('gcc.estado', 'ACTIVO')
            ->when(! empty($filtros['carrera_id']), fn ($query) => $query->where('c.id', (int) $filtros['carrera_id']))
            ->groupBy('c.id', 'c.nombre', 'gcc.cupo')
            ->select([
                'c.id',
                'c.nombre as carrera',
                DB::raw('COALESCE(gcc.cupo, 0) as cupos_ofertados'),
                DB::raw("SUM(CASE WHEN rd.estado = 'ADMITIDO_PRIMERA_OPCION' THEN 1 ELSE 0 END) as admitidos_primera"),
                DB::raw("SUM(CASE WHEN rd.estado = 'ADMITIDO_SEGUNDA_OPCION' THEN 1 ELSE 0 END) as admitidos_segunda"),
                // Los aprobados sin cupo no siempre tienen carrera_admitida_id; se detallan en reporte separado.
                DB::raw('0 as aprobados_sin_cupo'),
                DB::raw("SUM(CASE WHEN rd.estado IN ('ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION') THEN 1 ELSE 0 END) as cupos_usados"),
            ])
            ->orderBy('c.nombre')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();

        return $rows->map(function ($row) {
            $ocupacion = $this->calcularPorcentaje((int) $row->cupos_usados, (int) $row->cupos_ofertados);

            return [
                'id' => $row->id,
                'carrera' => $row->carrera,
                'cupos_ofertados' => (int) $row->cupos_ofertados,
                'admitidos_primera' => (int) $row->admitidos_primera,
                'admitidos_segunda' => (int) $row->admitidos_segunda,
                'aprobados_sin_cupo' => (int) $row->aprobados_sin_cupo,
                'cupos_usados' => (int) $row->cupos_usados,
                'ocupacion_cupos' => $ocupacion,
            ];
        });
    }

    public function consultarAprobadosSinCupo(Gestion $gestion, array $filtros = [], ?int $limit = null): Collection
    {
        return DB::table('RESULTADO_ADMISION as rd')
            ->join('POSTULANTE as p', 'p.id', '=', 'rd.postulante_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('RESULTADO_ACADEMICO as ra', function ($join) use ($gestion) {
                $join->on('ra.postulante_id', '=', 'p.id')
                    ->where('ra.gestion_id', '=', $gestion->id);
            })
            ->leftJoin('CARRERA as c1', 'c1.id', '=', 'p.carrera_primera_id')
            ->leftJoin('CARRERA as c2', 'c2.id', '=', 'p.carrera_segunda_id')
            ->where('rd.gestion_id', $gestion->id)
            ->where('rd.estado', 'APROBADO_SIN_CUPO')
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('p.ciudad_id', (int) $filtros['ciudad_id']))
            ->select([
                'p.id',
                'p.codigo_registro',
                DB::raw("TRIM(CONCAT(COALESCE(pe.nombres, ''), ' ', COALESCE(pe.apellido_paterno, ''), ' ', COALESCE(pe.apellido_materno, ''))) as postulante"),
                DB::raw('ROUND(COALESCE(ra.promedio_general, 0), 2) as promedio_general'),
                'c1.nombre as carrera_primera',
                'c2.nombre as carrera_segunda',
                'rd.observacion',
            ])
            ->orderByDesc('promedio_general')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'codigo_registro' => $row->codigo_registro,
                'postulante' => $row->postulante,
                'promedio_general' => (float) $row->promedio_general,
                'carrera_primera' => $row->carrera_primera,
                'carrera_segunda' => $row->carrera_segunda,
                'observacion' => $row->observacion,
            ]);
    }

    public function consultarDemandaCarrera(Gestion $gestion, array $filtros = [], ?int $limit = null): Collection
    {
        $opciones = DB::table('POSTULANTE as p')
            ->select([
                'p.carrera_primera_id as carrera_id',
                DB::raw('1 as opcion'),
            ])
            ->where('p.gestion_id', $gestion->id)
            ->whereNotNull('p.carrera_primera_id')
            ->unionAll(
                DB::table('POSTULANTE as p')
                    ->select([
                        'p.carrera_segunda_id as carrera_id',
                        DB::raw('2 as opcion'),
                    ])
                    ->where('p.gestion_id', $gestion->id)
                    ->whereNotNull('p.carrera_segunda_id')
            );

        $unido = DB::query()
            ->fromSub($opciones, 'opc')
            ->join('CARRERA as c', 'c.id', '=', 'opc.carrera_id')
            ->when(! empty($filtros['carrera_id']), fn ($query) => $query->where('c.id', (int) $filtros['carrera_id']))
            ->groupBy('c.id', 'c.nombre')
            ->select([
                'c.id',
                'c.nombre as carrera',
                DB::raw("SUM(CASE WHEN opc.opcion = 1 THEN 1 ELSE 0 END) as primera_opcion"),
                DB::raw("SUM(CASE WHEN opc.opcion = 2 THEN 1 ELSE 0 END) as segunda_opcion"),
                DB::raw('COUNT(*) as demanda_total'),
            ])
            ->orderByDesc('demanda_total')
            ->orderBy('c.nombre')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();

        return collect($unido)->map(fn ($row) => [
            'id' => $row->id,
            'carrera' => $row->carrera,
            'primera_opcion' => (int) $row->primera_opcion,
            'segunda_opcion' => (int) $row->segunda_opcion,
            'demanda_total' => (int) $row->demanda_total,
        ]);
    }

    public function consultarGeneroProcedencia(Gestion $gestion, array $filtros = [], ?int $limit = null): Collection
    {
        return DB::table('POSTULANTE as p')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('CIUDAD as ci', 'ci.id', '=', 'p.ciudad_id')
            ->leftJoin('CLASIFICACION_LOCALIDAD as cl', 'cl.id', '=', 'ci.clasificacion_localidad_id')
            ->where('p.gestion_id', $gestion->id)
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('ci.id', (int) $filtros['ciudad_id']))
            ->groupBy('cl.id', 'cl.nombre')
            ->select([
                DB::raw('COALESCE(cl.id, 0) as id'),
                DB::raw("COALESCE(cl.nombre, 'Sin clasificacion') as procedencia"),
                DB::raw("SUM(CASE WHEN UPPER(pe.sexo) = 'F' THEN 1 ELSE 0 END) as femenino"),
                DB::raw("SUM(CASE WHEN UPPER(pe.sexo) = 'M' THEN 1 ELSE 0 END) as masculino"),
                DB::raw('COUNT(*) as total'),
            ])
            ->orderByDesc('total')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'procedencia' => $row->procedencia,
                'femenino' => (int) $row->femenino,
                'masculino' => (int) $row->masculino,
                'total' => (int) $row->total,
            ]);
    }

    public function consultarAdmitidosPorProcedencia(Gestion $gestion, array $filtros = [], ?int $limit = null): Collection
    {
        $agruparPorCiudad = (bool) ($filtros['agrupar_por_ciudad'] ?? false);
        $procedenciaExpr = $agruparPorCiudad
            ? "COALESCE(ci.nombre, 'Sin ciudad')"
            : "COALESCE(cl.nombre, 'Sin clasificacion')";

        return DB::table('RESULTADO_ADMISION as rd')
            ->join('POSTULANTE as p', 'p.id', '=', 'rd.postulante_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('CIUDAD as ci', 'ci.id', '=', 'p.ciudad_id')
            ->leftJoin('CLASIFICACION_LOCALIDAD as cl', 'cl.id', '=', 'ci.clasificacion_localidad_id')
            ->where('rd.gestion_id', $gestion->id)
            ->whereIn('rd.estado', ['ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION'])
            ->when(! empty($filtros['procedencia_tipo']), fn ($query) => $query->whereRaw('UPPER(COALESCE(cl.nombre, \'\')) = ?', [mb_strtoupper((string) $filtros['procedencia_tipo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('ci.id', (int) $filtros['ciudad_id']))
            ->groupBy(DB::raw($procedenciaExpr))
            ->select([
                DB::raw("ROW_NUMBER() OVER () as id"),
                DB::raw($procedenciaExpr.' as procedencia'),
                DB::raw("SUM(CASE WHEN UPPER(pe.sexo) = 'F' THEN 1 ELSE 0 END) as femenino"),
                DB::raw("SUM(CASE WHEN UPPER(pe.sexo) = 'M' THEN 1 ELSE 0 END) as masculino"),
                DB::raw('COUNT(*) as total_admitidos'),
            ])
            ->orderByDesc('total_admitidos')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'procedencia' => $row->procedencia,
                'femenino' => (int) $row->femenino,
                'masculino' => (int) $row->masculino,
                'total_admitidos' => (int) $row->total_admitidos,
            ]);
    }

    public function consultarEmbudoCup(Gestion $gestion, array $filtros = []): Collection
    {
        $inscritos = DB::table('POSTULANTE as p')
            ->where('p.gestion_id', $gestion->id)
            ->count();
        $habilitados = DB::table('POSTULANTE as p')
            ->where('p.gestion_id', $gestion->id)
            ->where('p.estado', 'HABILITADO')
            ->count();
        $aprobados = DB::table('RESULTADO_ACADEMICO as ra')
            ->where('ra.gestion_id', $gestion->id)
            ->where('ra.estado', 'APROBADO')
            ->count();
        $admitidos = DB::table('RESULTADO_ADMISION as rd')
            ->where('rd.gestion_id', $gestion->id)
            ->whereIn('rd.estado', ['ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION'])
            ->count();
        $publicados = DB::table('RESULTADO_ADMISION as rd')
            ->where('rd.gestion_id', $gestion->id)
            ->where('rd.publicado', true)
            ->count();

        return collect([
            ['id' => 1, 'etapa' => 'Inscritos', 'total' => $inscritos],
            ['id' => 2, 'etapa' => 'Habilitados', 'total' => $habilitados],
            ['id' => 3, 'etapa' => 'Aprobados', 'total' => $aprobados],
            ['id' => 4, 'etapa' => 'Admitidos', 'total' => $admitidos],
            ['id' => 5, 'etapa' => 'Publicados', 'total' => $publicados],
        ]);
    }

    public function consultarDistribucionGenero(Gestion $gestion, array $filtros = []): Collection
    {
        return DB::table('POSTULANTE as p')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->where('p.gestion_id', $gestion->id)
            ->groupBy('pe.sexo')
            ->select([
                DB::raw("COALESCE(pe.sexo, 'S/D') as sexo"),
                DB::raw('COUNT(*) as total'),
            ])
            ->orderBy('sexo')
            ->get()
            ->map(fn ($row, $index) => [
                'id' => $index + 1,
                'sexo' => $row->sexo,
                'total' => (int) $row->total,
            ]);
    }

    public function consultarDistribucionProcedencia(Gestion $gestion, array $filtros = []): Collection
    {
        return DB::table('POSTULANTE as p')
            ->leftJoin('CIUDAD as ci', 'ci.id', '=', 'p.ciudad_id')
            ->leftJoin('CLASIFICACION_LOCALIDAD as cl', 'cl.id', '=', 'ci.clasificacion_localidad_id')
            ->where('p.gestion_id', $gestion->id)
            ->groupBy('cl.id', 'cl.nombre')
            ->select([
                DB::raw('COALESCE(cl.id, 0) as id'),
                DB::raw("COALESCE(cl.nombre, 'Sin clasificacion') as nombre"),
                DB::raw('COUNT(*) as total'),
            ])
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'nombre' => $row->nombre,
                'total' => (int) $row->total,
            ]);
    }

    public function consultarAdmisionFinal(Gestion $gestion, array $filtros = []): Collection
    {
        return DB::table('RESULTADO_ADMISION as rd')
            ->where('rd.gestion_id', $gestion->id)
            ->groupBy('rd.estado')
            ->select([
                DB::raw("COALESCE(rd.estado, 'SIN_RESULTADO') as estado"),
                DB::raw('COUNT(*) as total'),
            ])
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row, $index) => [
                'id' => $index + 1,
                'estado' => $row->estado,
                'total' => (int) $row->total,
            ]);
    }

    public function consultarComparativoResumido(array $filtros = []): array
    {
        return Gestion::query()
            ->orderByDesc('fecha_inicio')
            ->limit(3)
            ->get()
            ->map(fn (Gestion $gestion) => [
                'gestion' => $gestion->codigo,
                'inscritos' => DB::table('POSTULANTE')->where('gestion_id', $gestion->id)->count(),
                'aprobados' => DB::table('RESULTADO_ACADEMICO')->where('gestion_id', $gestion->id)->where('estado', 'APROBADO')->count(),
                'admitidos' => DB::table('RESULTADO_ADMISION')->where('gestion_id', $gestion->id)
                    ->whereIn('estado', ['ADMITIDO_PRIMERA_OPCION', 'ADMITIDO_SEGUNDA_OPCION'])
                    ->count(),
            ])
            ->all();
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

    private function calcularPorcentaje(int $parte, int $total): float
    {
        if ($total <= 0) {
            return 0;
        }

        return round(($parte * 100) / $total, 2);
    }

    private function armarReporte(
        Gestion $gestion,
        string $tipoReporte,
        string $titulo,
        array $columnas,
        array $filas,
        array $resumen = []
    ): array {
        return [
            'gestion' => $this->mapGestion($gestion),
            'tipo_reporte' => $tipoReporte,
            'titulo' => $titulo,
            'resumen' => $resumen,
            'columnas' => $columnas,
            'filas' => $filas,
            'total' => count($filas),
        ];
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
}
