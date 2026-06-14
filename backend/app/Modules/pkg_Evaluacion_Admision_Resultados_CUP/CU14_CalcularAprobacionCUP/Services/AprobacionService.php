<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU14_CalcularAprobacionCUP\Services;

use App\Models\EvaluacionConfig;
use App\Models\Gestion;
use App\Models\GestionMateria;
use App\Models\Postulante;
use App\Models\ResultadoAcademico;
use App\Models\ResultadoMateria;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AprobacionService
{
    // CU14 depende de las notas registradas en CU13.
    public function listarGestiones(): array
    {
        return Gestion::query()
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(fn (Gestion $gestion) => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
                'nota_minima_aprobacion' => (float) $gestion->nota_minima_aprobacion,
                'postulantes_habilitados' => Postulante::query()
                    ->where('gestion_id', $gestion->id)
                    ->where('estado', 'HABILITADO')
                    ->count(),
            ])
            ->all();
    }

    public function obtenerDetalleAprobacion(int $gestionId): array
    {
        $gestion = $this->validarGestion($gestionId);
        $postulantesHabilitados = $this->validarPostulantesHabilitados($gestion);
        $materias = $this->validarMateriasGestion($gestion);
        $evaluaciones = $this->validarTresEvaluacionesPorMateria($gestion);
        $calificaciones = $this->validarCalificacionesCompletas($gestion);

        return [
            'gestion' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
                'nota_minima_aprobacion' => (float) $gestion->nota_minima_aprobacion,
            ],
            'validacion' => [
                'postulantes_habilitados' => $postulantesHabilitados,
                'materias_activas' => $materias['materias_activas'],
                'grupo_materias_activas' => $materias['grupo_materias_activas'],
                'evaluaciones_activas' => $materias['evaluaciones_activas'],
                'materias_validadas' => $evaluaciones['materias_validadas'],
                'evaluaciones_requeridas' => $evaluaciones['evaluaciones_requeridas'],
                'ponderaciones_correctas' => $evaluaciones['ponderaciones_correctas'],
                'total_calificaciones_esperadas' => $calificaciones['total_calificaciones_esperadas'],
                'total_calificaciones_registradas' => $calificaciones['total_calificaciones_registradas'],
                'faltantes' => $calificaciones['faltantes'],
                'calculo_habilitado' => $calificaciones['calculo_habilitado'],
                'detalle_faltantes' => $calificaciones['detalle_faltantes'],
            ],
            'resumen' => $this->resumenResultados($gestion),
            'resultados_academicos' => $this->consultarResultadosAcademicos($gestion),
            'resultados_materia' => $this->consultarResultadosPorMateria($gestion),
        ];
    }

    public function calcular(int $gestionId, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestion($gestionId);
        $this->validarPostulantesHabilitados($gestion);
        $this->validarMateriasGestion($gestion);
        $evaluaciones = $this->validarTresEvaluacionesPorMateria($gestion);
        $calificaciones = $this->validarCalificacionesCompletas($gestion);

        if (! $calificaciones['calculo_habilitado']) {
            throw new RuntimeException(
                'No se puede calcular la aprobacion porque faltan '
                .$calificaciones['faltantes']
                .' calificaciones por registrar.',
                422
            );
        }

        $this->ejecutarProcedureCalculo($gestion, $actorId);

        return [
            'gestion' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
            ],
            'validacion' => [
                'materias_validadas' => $evaluaciones['materias_validadas'],
                'evaluaciones_requeridas' => $evaluaciones['evaluaciones_requeridas'],
                'ponderaciones_correctas' => $evaluaciones['ponderaciones_correctas'],
                'total_calificaciones_esperadas' => $calificaciones['total_calificaciones_esperadas'],
                'total_calificaciones_registradas' => $calificaciones['total_calificaciones_registradas'],
                'faltantes' => $calificaciones['faltantes'],
                'calculo_habilitado' => $calificaciones['calculo_habilitado'],
                'detalle_faltantes' => $calificaciones['detalle_faltantes'],
            ],
            'resumen' => $this->resumenResultados($gestion),
            'resultados_academicos' => $this->consultarResultadosAcademicos($gestion),
            'resultados_materia' => $this->consultarResultadosPorMateria($gestion),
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

    public function validarPostulantesHabilitados(Gestion $gestion): int
    {
        $cantidad = Postulante::query()
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'HABILITADO')
            ->count();

        if ($cantidad === 0) {
            throw new RuntimeException('La gestion seleccionada no tiene postulantes habilitados.', 422);
        }

        return $cantidad;
    }

    public function validarMateriasGestion(Gestion $gestion): array
    {
        // Antes de calcular se exige la configuracion completa de las 4 materias CUP.
        $materiasActivas = GestionMateria::query()
            ->with('materia')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ACTIVO')
            ->whereHas('materia', fn ($query) => $query->where('estado', 'ACTIVO'))
            ->get();

        if ($materiasActivas->isEmpty()) {
            throw new RuntimeException('La gestion seleccionada no tiene materias activas configuradas.', 422);
        }

        $esperadas = [
            'computacion' => ['com', 'computacion'],
            'matematicas' => ['mat', 'matematicas'],
            'fisica' => ['fis', 'fisica'],
            'ingles' => ['ing', 'ingles'],
        ];

        $materiasNormalizadas = $materiasActivas
            ->map(fn (GestionMateria $gestionMateria) => [
                'codigo' => $this->normalizarTexto($gestionMateria->materia?->codigo),
                'nombre' => $this->normalizarTexto($gestionMateria->materia?->nombre),
            ]);

        foreach ($esperadas as $variantes) {
            $encontrada = $materiasNormalizadas->contains(function (array $materia) use ($variantes) {
                return in_array($materia['codigo'], $variantes, true)
                    || in_array($materia['nombre'], $variantes, true);
            });

            if (! $encontrada) {
                throw new RuntimeException(
                    'La gestion debe tener configuradas las 4 materias del CUP: Computacion, Matematicas, Fisica e Ingles.',
                    422
                );
            }
        }

        $grupoMateriasActivas = DB::table('GRUPO_MATERIA as gm')
            ->join('GRUPO as g', 'g.id', '=', 'gm.grupo_id')
            ->join('GESTION_MATERIA as gest_mat', 'gest_mat.id', '=', 'gm.gestion_materia_id')
            ->where('g.gestion_id', $gestion->id)
            ->where('g.estado', 'ACTIVO')
            ->where('gest_mat.estado', 'ACTIVO')
            ->count();

        if ($grupoMateriasActivas === 0) {
            throw new RuntimeException('La gestion seleccionada no tiene grupos con materias activas asignadas.', 422);
        }

        $evaluacionesActivas = EvaluacionConfig::query()
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ACTIVO')
            ->count();

        if ($evaluacionesActivas === 0) {
            throw new RuntimeException('La gestion seleccionada no tiene evaluaciones activas configuradas.', 422);
        }

        return [
            'materias_activas' => $materiasActivas->count(),
            'grupo_materias_activas' => $grupoMateriasActivas,
            'evaluaciones_activas' => $evaluacionesActivas,
        ];
    }

    public function validarTresEvaluacionesPorMateria(Gestion $gestion): array
    {
        $materiasGestion = GestionMateria::query()
            ->with([
                'materia',
                'evaluacionesConfig' => fn ($query) => $query
                    ->where('estado', 'ACTIVO')
                    ->orderBy('numero_evaluacion'),
            ])
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ACTIVO')
            ->whereHas('materia', fn ($query) => $query->where('estado', 'ACTIVO'))
            ->get();

        foreach ($materiasGestion as $gestionMateria) {
            $materiaNombre = $gestionMateria->materia?->nombre ?? 'Sin nombre';
            $evaluacionesActivas = $gestionMateria->evaluacionesConfig;
            $numeros = $evaluacionesActivas
                ->pluck('numero_evaluacion')
                ->map(fn ($numero) => (int) $numero)
                ->sort()
                ->values()
                ->all();

            if (count($numeros) !== 3 || $numeros !== [1, 2, 3]) {
                throw new RuntimeException('La materia '.$materiaNombre.' debe tener las evaluaciones 1, 2 y 3 activas.', 422);
            }

            $duplicados = $evaluacionesActivas
                ->groupBy('numero_evaluacion')
                ->contains(fn (Collection $items) => $items->count() > 1);

            if ($duplicados) {
                throw new RuntimeException('La materia '.$materiaNombre.' debe tener las evaluaciones 1, 2 y 3 activas.', 422);
            }

            $sumaPonderacion = round((float) $evaluacionesActivas->sum('ponderacion'), 2);

            if (abs($sumaPonderacion - 100) > 0.01) {
                throw new RuntimeException('La ponderacion de la materia '.$materiaNombre.' debe sumar 100.', 422);
            }
        }

        return [
            'materias_validadas' => $materiasGestion->count(),
            'evaluaciones_requeridas' => $materiasGestion->count() * 3,
            'ponderaciones_correctas' => true,
        ];
    }

    public function validarCalificacionesCompletas(Gestion $gestion): array
    {
        $postulantesHabilitados = Postulante::query()
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'HABILITADO')
            ->count();

        $resumen = DB::table('POSTULANTE as p')
            ->join('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
            ->join('GRUPO as g', 'g.id', '=', 'gp.grupo_id')
            ->join('GRUPO_MATERIA as gm', 'gm.grupo_id', '=', 'gp.grupo_id')
            ->join('GESTION_MATERIA as gest_mat', 'gest_mat.id', '=', 'gm.gestion_materia_id')
            ->join('MATERIA as m', 'm.id', '=', 'gest_mat.materia_id')
            ->join('EVALUACION_CONFIG as ec', function ($join) {
                $join->on('ec.gestion_materia_id', '=', 'gm.gestion_materia_id')
                    ->on('ec.gestion_id', '=', 'p.gestion_id')
                    ->where('ec.estado', '=', 'ACTIVO');
            })
            ->leftJoin('CALIFICACION as c', function ($join) {
                $join->on('c.evaluacion_config_id', '=', 'ec.id')
                    ->on('c.postulante_id', '=', 'p.id');
            })
            ->where('p.gestion_id', $gestion->id)
            ->where('p.estado', 'HABILITADO')
            ->where('g.estado', 'ACTIVO')
            ->where('gest_mat.estado', 'ACTIVO')
            ->where('m.estado', 'ACTIVO')
            ->selectRaw('COUNT(*) as total_esperadas, COUNT(c.id) as total_registradas')
            ->first();

        $totalEsperadas = (int) ($resumen->total_esperadas ?? 0);
        $totalRegistradas = (int) ($resumen->total_registradas ?? 0);

        if ($totalEsperadas === 0) {
            throw new RuntimeException('No existen relaciones completas de grupo, materia y evaluacion para calcular la aprobacion.', 422);
        }

        $detalleFaltantes = DB::table('POSTULANTE as p')
            ->join('PERSONA as per', 'per.id', '=', 'p.persona_id')
            ->join('GRUPO_POSTULANTE as gp', 'gp.postulante_id', '=', 'p.id')
            ->join('GRUPO as g', 'g.id', '=', 'gp.grupo_id')
            ->join('GRUPO_MATERIA as gm', 'gm.grupo_id', '=', 'gp.grupo_id')
            ->join('GESTION_MATERIA as gest_mat', 'gest_mat.id', '=', 'gm.gestion_materia_id')
            ->join('MATERIA as m', 'm.id', '=', 'gest_mat.materia_id')
            ->join('EVALUACION_CONFIG as ec', function ($join) {
                $join->on('ec.gestion_materia_id', '=', 'gm.gestion_materia_id')
                    ->on('ec.gestion_id', '=', 'p.gestion_id')
                    ->where('ec.estado', '=', 'ACTIVO');
            })
            ->leftJoin('CALIFICACION as c', function ($join) {
                $join->on('c.evaluacion_config_id', '=', 'ec.id')
                    ->on('c.postulante_id', '=', 'p.id');
            })
            ->where('p.gestion_id', $gestion->id)
            ->where('p.estado', 'HABILITADO')
            ->where('g.estado', 'ACTIVO')
            ->where('gest_mat.estado', 'ACTIVO')
            ->where('m.estado', 'ACTIVO')
            ->whereNull('c.id')
            ->orderBy('g.codigo')
            ->orderBy('m.nombre')
            ->orderBy('ec.numero_evaluacion')
            ->limit(20)
            ->get([
                'p.id as postulante_id',
                'p.codigo_registro',
                'g.codigo as grupo_codigo',
                'm.nombre as materia_nombre',
                'ec.numero_evaluacion',
                'ec.nombre as evaluacion_nombre',
                'per.nombres',
                'per.apellido_paterno',
                'per.apellido_materno',
            ])
            ->values()
            ->map(fn ($item, $index) => [
                'id' => 'faltante-'.$index.'-'.$item->postulante_id.'-'.$item->numero_evaluacion,
                'postulante_id' => (int) $item->postulante_id,
                'codigo_registro' => $item->codigo_registro,
                'grupo_codigo' => $item->grupo_codigo,
                'materia_nombre' => $item->materia_nombre,
                'numero_evaluacion' => (int) $item->numero_evaluacion,
                'evaluacion_nombre' => $item->evaluacion_nombre,
                'nombre_completo' => trim(implode(' ', array_filter([
                    $item->nombres,
                    $item->apellido_paterno,
                    $item->apellido_materno,
                ]))),
            ])
            ->all();

        return [
            'postulantes_habilitados' => $postulantesHabilitados,
            'total_calificaciones_esperadas' => $totalEsperadas,
            'total_calificaciones_registradas' => $totalRegistradas,
            'faltantes' => max(0, $totalEsperadas - $totalRegistradas),
            'calculo_habilitado' => $totalEsperadas === $totalRegistradas,
            'detalle_faltantes' => $detalleFaltantes,
        ];
    }

    public function ejecutarProcedureCalculo(Gestion $gestion, int $actorId): void
    {
        try {
            DB::statement('CALL sp_calcular_resultados_academicos_gestion(?, ?)', [$gestion->id, $actorId]);
        } catch (Throwable $exception) {
            throw new RuntimeException('No se pudo calcular la aprobacion CUP: '.$exception->getMessage(), 422);
        }
    }

    public function consultarResultadosPorMateria(Gestion $gestion): array
    {
        return ResultadoMateria::query()
            ->with(['postulante.persona', 'gestionMateria.materia'])
            ->where('gestion_id', $gestion->id)
            ->orderBy('gestion_materia_id')
            ->orderBy('postulante_id')
            ->get()
            ->map(fn (ResultadoMateria $resultado) => [
                'id' => $resultado->id,
                'postulante_id' => $resultado->postulante_id,
                'gestion_materia_id' => $resultado->gestion_materia_id,
                'promedio_materia' => (float) $resultado->promedio_materia,
                'estado' => $resultado->estado,
                'calculado_en' => optional($resultado->calculado_en)->toISOString(),
                'postulante' => [
                    'id' => $resultado->postulante?->id,
                    'codigo_registro' => $resultado->postulante?->codigo_registro,
                    'nombre_completo' => trim(implode(' ', array_filter([
                        $resultado->postulante?->persona?->nombres,
                        $resultado->postulante?->persona?->apellido_paterno,
                        $resultado->postulante?->persona?->apellido_materno,
                    ]))),
                ],
                'materia' => [
                    'id' => $resultado->gestionMateria?->materia?->id,
                    'codigo' => $resultado->gestionMateria?->materia?->codigo,
                    'nombre' => $resultado->gestionMateria?->materia?->nombre,
                ],
            ])
            ->all();
    }

    public function consultarResultadosAcademicos(Gestion $gestion): array
    {
        return ResultadoAcademico::query()
            ->with(['postulante.persona'])
            ->where('gestion_id', $gestion->id)
            ->orderBy('postulante_id')
            ->get()
            ->map(fn (ResultadoAcademico $resultado) => [
                'id' => $resultado->id,
                'postulante_id' => $resultado->postulante_id,
                'promedio_general' => (float) $resultado->promedio_general,
                'estado' => $resultado->estado,
                'calculado_en' => optional($resultado->calculado_en)->toISOString(),
                'postulante' => [
                    'id' => $resultado->postulante?->id,
                    'codigo_registro' => $resultado->postulante?->codigo_registro,
                    'nombre_completo' => trim(implode(' ', array_filter([
                        $resultado->postulante?->persona?->nombres,
                        $resultado->postulante?->persona?->apellido_paterno,
                        $resultado->postulante?->persona?->apellido_materno,
                    ]))),
                ],
            ])
            ->all();
    }

    public function registrarBitacora(
        int $actorId,
        int $gestionId,
        string $descripcion,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            'CALCULAR',
            'RESULTADO_ACADEMICO',
            $gestionId,
            'EVALUACION',
            $descripcion,
            null,
            $datosDespues,
            $ipOrigen
        );
    }

    private function resumenResultados(Gestion $gestion): array
    {
        $resultados = ResultadoAcademico::query()
            ->where('gestion_id', $gestion->id)
            ->get();

        return [
            'total_postulantes' => $resultados->count(),
            'aprobados' => $resultados->where('estado', 'APROBADO')->count(),
            'reprobados' => $resultados->where('estado', 'REPROBADO')->count(),
            'pendientes' => $resultados->where('estado', 'PENDIENTE')->count(),
            'promedio_general' => round((float) ($resultados->avg('promedio_general') ?? 0), 2),
        ];
    }

    private function normalizarTexto(?string $texto): string
    {
        return Str::of((string) $texto)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]/', '')
            ->toString();
    }
}
