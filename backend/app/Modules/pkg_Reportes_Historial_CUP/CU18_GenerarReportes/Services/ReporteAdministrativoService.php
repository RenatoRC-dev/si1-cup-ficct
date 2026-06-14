<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services;

use App\Models\Gestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReporteAdministrativoService
{
    public function obtenerDashboardOperativo(array $filtros = []): array
    {
        $gestion = $this->resolverGestion($filtros['gestion_id'] ?? null);
        $ocupacionGrupos = $this->consultarOcupacionGrupos($gestion, $filtros);
        $aulasLibres = $this->consultarAulasLibres($gestion, $filtros);
        $aulasOcupadas = $this->consultarAulasOcupadas($gestion, $filtros);
        $docentesAsignados = $this->consultarDocentesAsignaciones($gestion, $filtros);
        $notasFaltantes = $this->consultarNotasFaltantes($gestion, $filtros);
        $pagosRequisitos = $this->consultarPagosRequisitos($gestion, $filtros);
        $flujoResultados = $this->consultarFlujoResultados($gestion);

        $inscritos = $this->basePostulantesQuery($gestion->id, $filtros)->count();
        $habilitados = $this->basePostulantesQuery($gestion->id, $filtros)
            ->where('p.estado', 'HABILITADO')
            ->count();
        $pagosPendientes = $this->basePagosQuery($gestion->id, $filtros)
            ->where('pg.estado', 'PENDIENTE')
            ->count();
        $pagosConfirmados = $this->basePagosQuery($gestion->id, $filtros)
            ->where('pg.estado', 'CONFIRMADO')
            ->count();
        $requisitosPendientes = $this->baseRequisitosQuery($gestion->id, $filtros)
            ->where('pr.estado', '!=', 'VALIDO')
            ->count();
        $gruposCreados = $ocupacionGrupos->count();
        $docentesTotal = $docentesAsignados->pluck('docente_gestion_id')->unique()->count();
        $aulasOcupadasTotal = $aulasOcupadas->pluck('aula_id')->unique()->count();
        $aulasActivasTotal = DB::table('AULA as a')
            ->where('a.estado', 'ACTIVO')
            ->count();
        $evaluacionesConfiguradas = DB::table('EVALUACION_CONFIG as ec')
            ->join('GESTION_MATERIA as gm', 'gm.id', '=', 'ec.gestion_materia_id')
            ->where('ec.gestion_id', $gestion->id)
            ->where('ec.estado', 'ACTIVO')
            ->where('gm.estado', 'ACTIVO')
            ->when(! empty($filtros['materia_id']), fn ($query) => $query->where('gm.materia_id', (int) $filtros['materia_id']))
            ->count();
        $resultadosAcademicos = DB::table('RESULTADO_ACADEMICO as ra')
            ->join('POSTULANTE as p', 'p.id', '=', 'ra.postulante_id')
            ->where('ra.gestion_id', $gestion->id)
            ->when(! empty($filtros['grupo_id']), function ($query) use ($filtros) {
                $query->join('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
                    ->where('gp.grupo_id', (int) $filtros['grupo_id']);
            })
            ->count();
        $resultadosAdmision = DB::table('RESULTADO_ADMISION as rd')
            ->join('POSTULANTE as p', 'p.id', '=', 'rd.postulante_id')
            ->where('rd.gestion_id', $gestion->id)
            ->when(! empty($filtros['grupo_id']), function ($query) use ($filtros) {
                $query->join('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
                    ->where('gp.grupo_id', (int) $filtros['grupo_id']);
            })
            ->count();
        $resultadosPublicados = DB::table('RESULTADO_ADMISION as rd')
            ->where('rd.gestion_id', $gestion->id)
            ->where('rd.publicado', true)
            ->count();

        return [
            'actor' => 'ADMINISTRADOR_ACADEMICO',
            'tipo_dashboard' => 'operativo',
            'gestion' => $this->mapGestion($gestion),
            'kpis' => [
                'inscritos' => $inscritos,
                'habilitados' => $habilitados,
                'no_habilitados' => max($inscritos - $habilitados, 0),
                'pagos_pendientes' => $pagosPendientes,
                'pagos_confirmados' => $pagosConfirmados,
                'requisitos_pendientes' => $requisitosPendientes,
                'grupos_creados' => $gruposCreados,
                'ocupacion_promedio_grupos' => round($ocupacionGrupos->avg('porcentaje_ocupacion') ?: 0, 2),
                'docentes_asignados' => $docentesTotal,
                'aulas_ocupadas' => $aulasOcupadasTotal,
                'aulas_libres' => max($aulasActivasTotal - $aulasOcupadasTotal, 0),
                'evaluaciones_configuradas' => $evaluacionesConfiguradas,
                'notas_faltantes' => $notasFaltantes->sum('faltantes'),
                'resultados_academicos_calculados' => $resultadosAcademicos,
                'resultados_admision_generados' => $resultadosAdmision,
                'resultados_publicados' => $resultadosPublicados,
            ],
            'secciones' => [
                'estado_inscripcion' => $this->consultarEstadoInscripcion($gestion, $filtros),
                'pagos_requisitos' => [
                    'resumen' => [
                        'pagos_pendientes' => $pagosPendientes,
                        'pagos_confirmados' => $pagosConfirmados,
                        'requisitos_pendientes' => $requisitosPendientes,
                    ],
                    'filas' => $pagosRequisitos->all(),
                ],
                'grupos_ocupacion' => $ocupacionGrupos->all(),
                'aulas_horarios' => [
                    'aulas_ocupadas' => $aulasOcupadas->all(),
                    'aulas_libres' => $aulasLibres->all(),
                ],
                'docentes_asignaciones' => $docentesAsignados->all(),
                'evaluaciones_notas' => [
                    'notas_faltantes' => $notasFaltantes->all(),
                    'evaluaciones_configuradas' => $evaluacionesConfiguradas,
                ],
                'flujo_resultados' => $flujoResultados,
            ],
        ];
    }

    public function generarReporte(string $tipoReporte, array $filtros = []): array
    {
        $gestion = $this->resolverGestion($filtros['gestion_id'] ?? null);

        return match ($tipoReporte) {
            'resumen_operativo' => $this->armarReporte(
                $gestion,
                'resumen_operativo',
                'Resumen operativo del CUP',
                [
                    ['key' => 'indicador', 'label' => 'Indicador'],
                    ['key' => 'valor', 'label' => 'Valor'],
                ],
                collect($this->obtenerDashboardOperativo($filtros)['kpis'])
                    ->map(fn ($valor, $clave) => ['id' => $clave, 'indicador' => $clave, 'valor' => $valor])
                    ->values()
                    ->all(),
                ['total_indicadores' => 15]
            ),
            'aulas_libres' => $this->armarReporte(
                $gestion,
                'aulas_libres',
                'Aulas libres por horario',
                [
                    ['key' => 'dia_semana', 'label' => 'Dia'],
                    ['key' => 'turno', 'label' => 'Turno'],
                    ['key' => 'bloque', 'label' => 'Bloque horario'],
                    ['key' => 'aulas_libres', 'label' => 'Aulas libres'],
                    ['key' => 'detalle', 'label' => 'Detalle'],
                ],
                $this->consultarAulasLibres($gestion, $filtros)->all(),
                ['total_franjas' => $this->consultarAulasLibres($gestion, $filtros)->count()]
            ),
            'ocupacion_grupos' => $this->armarReporte(
                $gestion,
                'ocupacion_grupos',
                'Ocupacion de grupos',
                [
                    ['key' => 'codigo', 'label' => 'Codigo'],
                    ['key' => 'grupo', 'label' => 'Grupo'],
                    ['key' => 'capacidad_maxima', 'label' => 'Capacidad'],
                    ['key' => 'asignados', 'label' => 'Asignados'],
                    ['key' => 'porcentaje_ocupacion', 'label' => 'Ocupacion %'],
                ],
                $this->consultarOcupacionGrupos($gestion, $filtros)->all(),
                ['grupos' => $this->consultarOcupacionGrupos($gestion, $filtros)->count()]
            ),
            'pagos_requisitos' => $this->armarReporte(
                $gestion,
                'pagos_requisitos',
                'Estado de pagos y requisitos',
                [
                    ['key' => 'codigo_registro', 'label' => 'Codigo'],
                    ['key' => 'postulante', 'label' => 'Postulante'],
                    ['key' => 'grupo', 'label' => 'Grupo'],
                    ['key' => 'estado_postulante', 'label' => 'Estado'],
                    ['key' => 'estado_pago', 'label' => 'Pago'],
                    ['key' => 'requisitos_validos', 'label' => 'Requisitos validos'],
                    ['key' => 'requisitos_pendientes', 'label' => 'Pendientes'],
                ],
                $this->consultarPagosRequisitos($gestion, $filtros)->all(),
                ['postulantes' => $this->consultarPagosRequisitos($gestion, $filtros)->count()]
            ),
            'notas_faltantes' => $this->armarReporte(
                $gestion,
                'notas_faltantes',
                'Notas faltantes por grupo y materia',
                [
                    ['key' => 'grupo', 'label' => 'Grupo'],
                    ['key' => 'materia', 'label' => 'Materia'],
                    ['key' => 'evaluacion', 'label' => 'Evaluacion'],
                    ['key' => 'faltantes', 'label' => 'Notas faltantes'],
                ],
                $this->consultarNotasFaltantes($gestion, $filtros)->all(),
                ['faltantes_totales' => $this->consultarNotasFaltantes($gestion, $filtros)->sum('faltantes')]
            ),
            default => throw new RuntimeException('Tipo de reporte administrativo no reconocido.', 422),
        };
    }

    public function consultarAulasLibres(Gestion $gestion, array $filtros = []): Collection
    {
        // En BD dia_semana es numerico; se convierte para mostrarlo como texto.
        $diaFiltro = $this->normalizarDiaSemana($filtros['dia_semana'] ?? null);
        $dias = $diaFiltro ? [$diaFiltro] : [1, 2, 3, 4, 5, 6];

        // AULA no tiene nombre; se usa codigo como identificador visible.
        $aulas = DB::table('AULA as a')
            ->where('a.estado', 'ACTIVO')
            ->orderBy('a.codigo')
            ->get(['a.id', 'a.codigo']);

        $bloques = DB::table('BLOQUE_HORARIO as bh')
            ->join('TURNO as t', 't.id', '=', 'bh.turno_id')
            ->where('bh.estado', 'ACTIVO')
            ->where('t.estado', 'ACTIVO')
            ->when(! empty($filtros['turno_id']), fn ($query) => $query->where('bh.turno_id', (int) $filtros['turno_id']))
            ->when(! empty($filtros['bloque_horario_id']), fn ($query) => $query->where('bh.id', (int) $filtros['bloque_horario_id']))
            ->orderBy('t.nombre')
            ->orderBy('bh.hora_inicio')
            ->get(['bh.id', 'bh.nombre', 'bh.turno_id', 't.nombre as turno']);

        $ocupadas = DB::table('ASIGNACION_ACADEMICA as aa')
            ->where('aa.gestion_id', $gestion->id)
            ->where('aa.estado', 'ACTIVO')
            ->when($diaFiltro, fn ($query) => $query->where('aa.dia_semana', $diaFiltro))
            ->when(! empty($filtros['bloque_horario_id']), fn ($query) => $query->where('aa.bloque_horario_id', (int) $filtros['bloque_horario_id']))
            ->selectRaw("aa.aula_id, CONCAT(aa.dia_semana, '-', aa.bloque_horario_id, '-', aa.aula_id) as clave_ocupacion")
            ->get()
            ->pluck('aula_id', 'clave_ocupacion');

        $filas = collect();
        $id = 1;

        foreach ($dias as $dia) {
            foreach ($bloques as $bloque) {
                $libres = $aulas
                    ->filter(fn ($aula) => ! $ocupadas->has($dia.'-'.$bloque->id.'-'.$aula->id))
                    ->pluck('codigo')
                    ->values();

                $filas->push([
                    'id' => $id++,
                    'dia_semana' => $this->nombreDiaSemana($dia),
                    'turno' => $bloque->turno,
                    'bloque' => $bloque->nombre,
                    'aulas_libres' => $libres->count(),
                    'detalle' => $libres->implode(', '),
                ]);
            }
        }

        return $filas;
    }

    public function consultarAulasOcupadas(Gestion $gestion, array $filtros = []): Collection
    {
        $diaFiltro = $this->normalizarDiaSemana($filtros['dia_semana'] ?? null);

        return DB::table('ASIGNACION_ACADEMICA as aa')
            ->join('AULA as a', 'a.id', '=', 'aa.aula_id')
            ->join('BLOQUE_HORARIO as bh', 'bh.id', '=', 'aa.bloque_horario_id')
            ->join('TURNO as t', 't.id', '=', 'bh.turno_id')
            ->where('aa.gestion_id', $gestion->id)
            ->where('aa.estado', 'ACTIVO')
            ->when($diaFiltro, fn ($query) => $query->where('aa.dia_semana', $diaFiltro))
            ->when(! empty($filtros['turno_id']), fn ($query) => $query->where('t.id', (int) $filtros['turno_id']))
            ->when(! empty($filtros['bloque_horario_id']), fn ($query) => $query->where('bh.id', (int) $filtros['bloque_horario_id']))
            ->select([
                DB::raw("ROW_NUMBER() OVER () as id"),
                'a.id as aula_id',
                'a.codigo as aula',
                'aa.dia_semana',
                't.nombre as turno',
                'bh.nombre as bloque',
            ])
            ->orderBy('a.codigo')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'aula_id' => $row->aula_id,
                'aula' => $row->aula,
                'dia_semana' => $this->nombreDiaSemana((int) $row->dia_semana),
                'turno' => $row->turno,
                'bloque' => $row->bloque,
            ]);
    }

    public function consultarOcupacionGrupos(Gestion $gestion, array $filtros = []): Collection
    {
        return DB::table('GRUPO as g')
            ->leftJoin('GRUPO_POSTULANTE as gp', 'gp.grupo_id', '=', 'g.id')
            ->leftJoin('GRUPO_MATERIA as gm', 'gm.grupo_id', '=', 'g.id')
            ->leftJoin('GESTION_MATERIA as gem', 'gem.id', '=', 'gm.gestion_materia_id')
            ->where('g.gestion_id', $gestion->id)
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('g.id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['materia_id']), fn ($query) => $query->where('gem.materia_id', (int) $filtros['materia_id']))
            ->groupBy('g.id', 'g.codigo', 'g.nombre', 'g.capacidad_maxima')
            ->select([
                'g.id',
                'g.codigo',
                'g.nombre as grupo',
                DB::raw('COALESCE(g.capacidad_maxima, 0) as capacidad_maxima'),
                DB::raw('COUNT(DISTINCT gp.postulante_id) as asignados'),
                DB::raw("
                    CASE
                        WHEN COALESCE(g.capacidad_maxima, 0) = 0 THEN 0
                        ELSE ROUND((COUNT(DISTINCT gp.postulante_id) * 100.0) / g.capacidad_maxima, 2)
                    END as porcentaje_ocupacion
                "),
            ])
            ->orderBy('g.nombre')
            ->get();
    }

    public function consultarDocentesAsignaciones(Gestion $gestion, array $filtros = []): Collection
    {
        $diaFiltro = $this->normalizarDiaSemana($filtros['dia_semana'] ?? null);

        return DB::table('ASIGNACION_ACADEMICA as aa')
            ->join('DOCENTE_GESTION as dg', 'dg.id', '=', 'aa.docente_gestion_id')
            ->join('DOCENTE as d', 'd.id', '=', 'dg.docente_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'd.persona_id')
            ->join('GRUPO_MATERIA as gm', 'gm.id', '=', 'aa.grupo_materia_id')
            ->join('GRUPO as g', 'g.id', '=', 'gm.grupo_id')
            ->join('GESTION_MATERIA as gem', 'gem.id', '=', 'gm.gestion_materia_id')
            ->join('MATERIA as m', 'm.id', '=', 'gem.materia_id')
            ->where('aa.gestion_id', $gestion->id)
            ->where('aa.estado', 'ACTIVO')
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('g.id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['materia_id']), fn ($query) => $query->where('m.id', (int) $filtros['materia_id']))
            ->when($diaFiltro, fn ($query) => $query->where('aa.dia_semana', $diaFiltro))
            ->groupBy('dg.id', 'pe.nombres', 'pe.apellido_paterno', 'pe.apellido_materno')
            ->select([
                DB::raw('ROW_NUMBER() OVER () as id'),
                'dg.id as docente_gestion_id',
                DB::raw("TRIM(CONCAT(COALESCE(pe.nombres, ''), ' ', COALESCE(pe.apellido_paterno, ''), ' ', COALESCE(pe.apellido_materno, ''))) as docente"),
                DB::raw('COUNT(DISTINCT g.id) as grupos_asignados'),
                DB::raw('COUNT(DISTINCT m.id) as materias_asignadas'),
            ])
            ->orderByDesc('grupos_asignados')
            ->orderBy('docente')
            ->get();
    }

    public function consultarNotasFaltantes(Gestion $gestion, array $filtros = []): Collection
    {
        return DB::table('GRUPO_POSTULANTE as gp')
            ->join('POSTULANTE as p', 'p.id', '=', 'gp.postulante_id')
            ->join('GRUPO as g', 'g.id', '=', 'gp.grupo_id')
            ->join('GRUPO_MATERIA as gm', 'gm.grupo_id', '=', 'g.id')
            ->join('GESTION_MATERIA as gem', 'gem.id', '=', 'gm.gestion_materia_id')
            ->join('MATERIA as m', 'm.id', '=', 'gem.materia_id')
            ->join('EVALUACION_CONFIG as ec', function ($join) use ($gestion) {
                $join->on('ec.gestion_materia_id', '=', 'gem.id')
                    ->where('ec.gestion_id', '=', $gestion->id)
                    ->where('ec.estado', '=', 'ACTIVO');
            })
            ->leftJoin('CALIFICACION as c', function ($join) use ($gestion) {
                $join->on('c.evaluacion_config_id', '=', 'ec.id')
                    ->on('c.postulante_id', '=', 'p.id')
                    ->where('c.gestion_id', '=', $gestion->id);
            })
            ->leftJoin('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->where('g.gestion_id', $gestion->id)
            ->where('p.estado', 'HABILITADO')
            ->where('gem.estado', 'ACTIVO')
            ->whereNull('c.id')
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('g.id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['materia_id']), fn ($query) => $query->where('m.id', (int) $filtros['materia_id']))
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('p.ciudad_id', (int) $filtros['ciudad_id']))
            ->groupBy('g.id', 'g.nombre', 'm.nombre', 'ec.numero_evaluacion')
            ->select([
                DB::raw('ROW_NUMBER() OVER () as id'),
                'g.nombre as grupo',
                'm.nombre as materia',
                'ec.numero_evaluacion as evaluacion',
                DB::raw('COUNT(*) as faltantes'),
            ])
            ->orderByDesc('faltantes')
            ->orderBy('grupo')
            ->orderBy('materia')
            ->get();
    }

    public function consultarPagosRequisitos(Gestion $gestion, array $filtros = []): Collection
    {
        $sqlPagos = <<<'SQL'
(
    SELECT pg.postulante_id,
           MAX(CASE WHEN pg.estado = 'CONFIRMADO' THEN 1 ELSE 0 END) as tiene_pago_confirmado,
           MAX(pg.estado) as estado_pago
    FROM "PAGO" pg
    GROUP BY pg.postulante_id
) pagos
SQL;

        $sqlRequisitos = <<<'SQL'
(
    SELECT pr.postulante_id,
           SUM(CASE WHEN pr.estado = 'VALIDO' THEN 1 ELSE 0 END) as requisitos_validos,
           SUM(CASE WHEN pr.estado <> 'VALIDO' THEN 1 ELSE 0 END) as requisitos_pendientes
    FROM "POSTULANTE_REQUISITO" pr
    GROUP BY pr.postulante_id
) req
SQL;

        return $this->basePostulantesQuery($gestion->id, $filtros)
            ->leftJoin(DB::raw($sqlPagos), 'pagos.postulante_id', '=', 'p.id')
            ->leftJoin(DB::raw($sqlRequisitos), 'req.postulante_id', '=', 'p.id')
            ->select([
                'p.id',
                'p.codigo_registro',
                DB::raw("TRIM(CONCAT(COALESCE(pe.nombres, ''), ' ', COALESCE(pe.apellido_paterno, ''), ' ', COALESCE(pe.apellido_materno, ''))) as postulante"),
                'g.nombre as grupo',
                'p.estado as estado_postulante',
                DB::raw("COALESCE(pagos.estado_pago, 'SIN_PAGO') as estado_pago"),
                DB::raw('COALESCE(req.requisitos_validos, 0) as requisitos_validos'),
                DB::raw('COALESCE(req.requisitos_pendientes, 0) as requisitos_pendientes'),
            ])
            ->orderBy('postulante')
            ->limit((int) ($filtros['limit'] ?? 80))
            ->get();
    }

    public function consultarFlujoResultados(Gestion $gestion): array
    {
        return [
            'habilitados' => DB::table('POSTULANTE')
                ->where('gestion_id', $gestion->id)
                ->where('estado', 'HABILITADO')
                ->count(),
            'resultados_academicos' => DB::table('RESULTADO_ACADEMICO')
                ->where('gestion_id', $gestion->id)
                ->count(),
            'resultados_admision' => DB::table('RESULTADO_ADMISION')
                ->where('gestion_id', $gestion->id)
                ->count(),
            'resultados_publicados' => DB::table('RESULTADO_ADMISION')
                ->where('gestion_id', $gestion->id)
                ->where('publicado', true)
                ->count(),
        ];
    }

    private function consultarEstadoInscripcion(Gestion $gestion, array $filtros = []): array
    {
        return $this->basePostulantesQuery($gestion->id, $filtros)
            ->groupBy('p.estado')
            ->select([
                'p.estado',
                DB::raw('COUNT(*) as total'),
            ])
            ->orderBy('p.estado')
            ->get()
            ->map(fn ($item, $index) => [
                'id' => $index + 1,
                'estado' => $item->estado,
                'total' => (int) $item->total,
            ])
            ->all();
    }

    private function basePostulantesQuery(int $gestionId, array $filtros = [])
    {
        return DB::table('POSTULANTE as p')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
            ->leftJoin('GRUPO as g', 'g.id', '=', 'gp.grupo_id')
            ->where('p.gestion_id', $gestionId)
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('g.id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('p.ciudad_id', (int) $filtros['ciudad_id']))
            ->when(! empty($filtros['estado']), fn ($query) => $query->where('p.estado', (string) $filtros['estado']))
            ->when(! empty($filtros['carrera_id']), function ($query) use ($filtros) {
                $carreraId = (int) $filtros['carrera_id'];
                $query->where(function ($subQuery) use ($carreraId) {
                    $subQuery->where('p.carrera_primera_id', $carreraId)
                        ->orWhere('p.carrera_segunda_id', $carreraId);
                });
            });
    }

    private function basePagosQuery(int $gestionId, array $filtros = [])
    {
        return DB::table('PAGO as pg')
            ->join('POSTULANTE as p', 'p.id', '=', 'pg.postulante_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
            ->where('p.gestion_id', $gestionId)
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('gp.grupo_id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('p.ciudad_id', (int) $filtros['ciudad_id']));
    }

    private function baseRequisitosQuery(int $gestionId, array $filtros = [])
    {
        return DB::table('POSTULANTE_REQUISITO as pr')
            ->join('POSTULANTE as p', 'p.id', '=', 'pr.postulante_id')
            ->join('PERSONA as pe', 'pe.id', '=', 'p.persona_id')
            ->leftJoin('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
            ->where('p.gestion_id', $gestionId)
            ->when(! empty($filtros['grupo_id']), fn ($query) => $query->where('gp.grupo_id', (int) $filtros['grupo_id']))
            ->when(! empty($filtros['sexo']), fn ($query) => $query->whereRaw('UPPER(pe.sexo) = ?', [mb_strtoupper((string) $filtros['sexo'])]))
            ->when(! empty($filtros['ciudad_id']), fn ($query) => $query->where('p.ciudad_id', (int) $filtros['ciudad_id']));
    }

    public function normalizarDiaSemana($valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_numeric($valor)) {
            $numero = (int) $valor;

            return $numero >= 1 && $numero <= 7 ? $numero : null;
        }

        $mapa = array_flip($this->mapaDiasSemana());
        $clave = mb_strtoupper(trim((string) $valor));

        return $mapa[$clave] ?? null;
    }

    public function nombreDiaSemana($numero): string
    {
        return $this->mapaDiasSemana()[(int) $numero] ?? 'SIN_DIA';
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

    private function mapaDiasSemana(): array
    {
        return [
            1 => 'LUNES',
            2 => 'MARTES',
            3 => 'MIERCOLES',
            4 => 'JUEVES',
            5 => 'VIERNES',
            6 => 'SABADO',
            7 => 'DOMINGO',
        ];
    }
}
