<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Services;

use App\Models\AsignacionAcademica;
use App\Models\Calificacion;
use App\Models\Docente;
use App\Models\EvaluacionConfig;
use App\Models\Gestion;
use App\Models\GrupoMateria;
use App\Models\GrupoPostulante;
use App\Models\Usuario;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EvaluacionService
{
    // CU14 depende de las notas registradas en CU13.
    public function listarEvaluaciones(array $filtros, int $usuarioId, array $roles): array
    {
        $query = EvaluacionConfig::query()
            ->with($this->relations())
            ->withCount('calificaciones')
            ->orderByDesc('gestion_id')
            ->orderBy('gestion_materia_id')
            ->orderBy('numero_evaluacion');

        if (! empty($filtros['gestion_id'])) {
            $query->where('gestion_id', (int) $filtros['gestion_id']);
        }

        if (! empty($filtros['grupo_materia_id'])) {
            $grupoMateria = $this->validarGrupoMateria((int) $filtros['grupo_materia_id'], $filtros['gestion_id'] ?? null);

            if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
                $this->validarAccesoDocente($usuarioId, $grupoMateria->grupo->gestion_id, $grupoMateria->id);
            }

            $query->where('gestion_materia_id', $grupoMateria->gestion_materia_id);
        }

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            $docente = $this->obtenerDocenteAutenticado($usuarioId);

            $query->whereHas('gestionMateria.grupoMaterias.asignacionesAcademicas', function ($subQuery) use ($docente) {
                $subQuery
                    ->where('estado', 'ACTIVO')
                    ->whereHas('docenteGestion', fn ($docenteQuery) => $docenteQuery->where('docente_id', $docente->id));
            });
        }

        return $query
            ->get()
            ->map(fn (EvaluacionConfig $evaluacion) => $this->mapEvaluacion($evaluacion))
            ->all();
    }

    public function obtenerDetalleEvaluacion(int $id, int $usuarioId, array $roles): array
    {
        $evaluacion = $this->buscarEvaluacion($id);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            $this->validarAccesoDocente(
                $usuarioId,
                $evaluacion->gestion_id,
                null,
                $evaluacion->gestion_materia_id
            );
        }

        return $this->mapEvaluacion($evaluacion);
    }

    public function crearEvaluacion(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestionEvaluacion((int) $data['gestion_id'], false);
        $grupoMateria = GrupoMateria::query()
            ->with(['grupo.gestion', 'gestionMateria.materia'])
            ->where('gestion_materia_id', (int) $data['gestion_materia_id'])
            ->whereHas('grupo', fn ($query) => $query->where('gestion_id', $gestion->id))
            ->first();

        if (! $grupoMateria) {
            throw new RuntimeException('La materia seleccionada no esta vinculada a ningun grupo de la gestion.', 422);
        }

        $grupoMateria = $this->validarGrupoMateria($grupoMateria->id, $gestion->id);
        $this->validarDuplicadoEvaluacion($gestion->id, $grupoMateria->gestion_materia_id, (int) $data['numero_evaluacion']);
        $this->validarPonderacionTotalMateria(
            $grupoMateria->gestion_materia_id,
            (float) $data['ponderacion'],
            null,
            $data['estado'] ?? 'ACTIVO'
        );

        $evaluacion = EvaluacionConfig::query()->create([
            'gestion_id' => $gestion->id,
            'gestion_materia_id' => $grupoMateria->gestion_materia_id,
            'numero_evaluacion' => (int) $data['numero_evaluacion'],
            'nombre' => trim($data['nombre']),
            'ponderacion' => (float) $data['ponderacion'],
            'estado' => $data['estado'] ?? 'ACTIVO',
            'creado_en' => now(),
        ]);

        $evaluacion->load($this->relations())->loadCount('calificaciones');

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'EVALUACION_CONFIG',
            $evaluacion->id,
            'Evaluacion registrada correctamente.',
            null,
            $this->mapEvaluacion($evaluacion),
            $ipOrigen
        );

        return $this->mapEvaluacion($evaluacion);
    }

    public function actualizarEvaluacion(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $evaluacion = $this->buscarEvaluacion($id);
        $gestion = $this->validarGestionEvaluacion((int) $data['gestion_id'], false);
        $grupoMateria = GrupoMateria::query()
            ->with(['grupo.gestion', 'gestionMateria.materia'])
            ->where('gestion_materia_id', (int) $data['gestion_materia_id'])
            ->whereHas('grupo', fn ($query) => $query->where('gestion_id', $gestion->id))
            ->first();

        if (! $grupoMateria) {
            throw new RuntimeException('La materia seleccionada no esta vinculada a ningun grupo de la gestion.', 422);
        }

        $grupoMateria = $this->validarGrupoMateria($grupoMateria->id, $gestion->id);
        $this->validarDuplicadoEvaluacion(
            $gestion->id,
            $grupoMateria->gestion_materia_id,
            (int) $data['numero_evaluacion'],
            $evaluacion->id
        );
        $this->validarPonderacionTotalMateria(
            $grupoMateria->gestion_materia_id,
            (float) $data['ponderacion'],
            $evaluacion->id,
            $data['estado'] ?? $evaluacion->estado
        );

        $antes = $this->mapEvaluacion($evaluacion);

        $evaluacion->update([
            'gestion_id' => $gestion->id,
            'gestion_materia_id' => $grupoMateria->gestion_materia_id,
            'numero_evaluacion' => (int) $data['numero_evaluacion'],
            'nombre' => trim($data['nombre']),
            'ponderacion' => (float) $data['ponderacion'],
            'estado' => $data['estado'] ?? $evaluacion->estado,
        ]);

        $evaluacion->refresh()->load($this->relations())->loadCount('calificaciones');

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'EVALUACION_CONFIG',
            $evaluacion->id,
            'Evaluacion actualizada correctamente.',
            $antes,
            $this->mapEvaluacion($evaluacion),
            $ipOrigen
        );

        return $this->mapEvaluacion($evaluacion);
    }

    public function cambiarEstado(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de evaluacion no valido.', 422);
        }

        $evaluacion = $this->buscarEvaluacion($id);
        $this->validarGestionEvaluacion($evaluacion->gestion_id, false);
        $antes = $this->mapEvaluacion($evaluacion);

        $evaluacion->update(['estado' => $estado]);
        $evaluacion->refresh()->load($this->relations())->loadCount('calificaciones');

        $despues = $this->mapEvaluacion($evaluacion);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'EVALUACION_CONFIG',
            $evaluacion->id,
            'Estado de la evaluacion actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapEvaluacion($evaluacion);
    }

    public function listarCatalogos(int $usuarioId, array $roles): array
    {
        $grupos = $this->obtenerGruposCatalogo($usuarioId, $roles);
        $gestiones = collect($grupos)
            ->map(fn (array $grupo) => $grupo['gestion'])
            ->filter()
            ->unique('id')
            ->values()
            ->all();

        $evaluaciones = collect($grupos)
            ->flatMap(fn (array $grupo) => $grupo['grupo_materias'])
            ->flatMap(fn (array $grupoMateria) => $grupoMateria['evaluaciones'])
            ->unique('id')
            ->values()
            ->all();

        return [
            'gestiones' => $gestiones,
            'grupos' => $grupos,
            'evaluaciones' => $evaluaciones,
            'numeros_evaluacion' => [1, 2, 3],
        ];
    }

    public function consultarNotas(array $filtros, int $usuarioId, array $roles): array
    {
        $gestion = $this->validarGestionEvaluacion((int) $filtros['gestion_id']);
        $grupoMateria = $this->validarGrupoMateria((int) $filtros['grupo_materia_id'], $gestion->id);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            $this->validarAccesoDocente($usuarioId, $gestion->id, $grupoMateria->id);
        }

        $evaluacion = $this->validarEvaluacionActiva(
            (int) $filtros['evaluacion_config_id'],
            $gestion->id,
            $grupoMateria,
            false
        );

        $postulantesGrupo = $this->validarPostulantesGrupo($grupoMateria, []);
        $notas = Calificacion::query()
            ->where('gestion_id', $gestion->id)
            ->where('evaluacion_config_id', $evaluacion->id)
            ->whereIn('postulante_id', $postulantesGrupo->pluck('postulante_id'))
            ->get()
            ->keyBy('postulante_id');

        return [
            'gestion' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
            ],
            'grupo' => [
                'id' => $grupoMateria->grupo->id,
                'codigo' => $grupoMateria->grupo->codigo,
                'nombre' => $grupoMateria->grupo->nombre,
                'estado' => $grupoMateria->grupo->estado,
            ],
            'materia' => [
                'id' => $grupoMateria->gestionMateria->materia->id,
                'codigo' => $grupoMateria->gestionMateria->materia->codigo,
                'nombre' => $grupoMateria->gestionMateria->materia->nombre,
            ],
            'evaluacion' => $this->mapEvaluacion($evaluacion),
            'postulantes' => $postulantesGrupo
                ->map(function (GrupoPostulante $item) use ($notas) {
                    $calificacion = $notas->get($item->postulante_id);

                    return [
                        'id' => $item->id,
                        'postulante_id' => $item->postulante_id,
                        'codigo_registro' => $item->postulante->codigo_registro,
                        'estado' => $item->postulante->estado,
                        'nombre_completo' => trim(implode(' ', array_filter([
                            $item->postulante->persona?->nombres,
                            $item->postulante->persona?->apellido_paterno,
                            $item->postulante->persona?->apellido_materno,
                        ]))),
                        'nota' => $calificacion ? (float) $calificacion->nota : null,
                        'calificacion_id' => $calificacion?->id,
                    ];
                })
                ->values()
                ->all(),
        ];
    }

    public function validarAccesoDocente(
        int $usuarioId,
        int $gestionId,
        ?int $grupoMateriaId = null,
        ?int $gestionMateriaId = null
    ): void {
        $docente = $this->obtenerDocenteAutenticado($usuarioId);

        $asignacion = AsignacionAcademica::query()
            ->where('gestion_id', $gestionId)
            ->where('estado', 'ACTIVO')
            ->whereHas('docenteGestion', fn ($query) => $query->where('docente_id', $docente->id));

        if ($grupoMateriaId) {
            $asignacion->where('grupo_materia_id', $grupoMateriaId);
        }

        if ($gestionMateriaId) {
            $asignacion->whereHas('grupoMateria', fn ($query) => $query->where('gestion_materia_id', $gestionMateriaId));
        }

        if (! $asignacion->exists()) {
            throw new RuntimeException('El docente no tiene asignacion activa para registrar notas en este grupo o materia.', 403);
        }
    }

    public function validarGestionEvaluacion(int $gestionId, bool $permiteConsulta = true): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada.', 404);
        }

        if (! $permiteConsulta && $gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se pueden modificar evaluaciones en una gestion cerrada.', 422);
        }

        return $gestion;
    }

    public function validarGrupoMateria(int $grupoMateriaId, ?int $gestionId = null): GrupoMateria
    {
        $grupoMateria = GrupoMateria::query()
            ->with(['grupo.gestion', 'gestionMateria.materia'])
            ->find($grupoMateriaId);

        if (! $grupoMateria) {
            throw new RuntimeException('Grupo y materia no encontrados.', 404);
        }

        if (! $grupoMateria->grupo || $grupoMateria->grupo->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden usar grupos activos para registrar notas.', 422);
        }

        if (! $grupoMateria->gestionMateria || $grupoMateria->gestionMateria->estado !== 'ACTIVO') {
            throw new RuntimeException('La materia del grupo no esta activa en la gestion seleccionada.', 422);
        }

        if (! $grupoMateria->gestionMateria->materia || $grupoMateria->gestionMateria->materia->estado !== 'ACTIVO') {
            throw new RuntimeException('La materia seleccionada no esta activa.', 422);
        }

        if ($gestionId && (
            (int) $grupoMateria->grupo->gestion_id !== (int) $gestionId
            || (int) $grupoMateria->gestionMateria->gestion_id !== (int) $gestionId
        )) {
            throw new RuntimeException('El grupo y la materia no pertenecen a la gestion seleccionada.', 422);
        }

        return $grupoMateria;
    }

    public function validarPostulantesGrupo(GrupoMateria $grupoMateria, array $postulanteIds): Collection
    {
        $ids = $this->normalizarIds($postulanteIds);

        $query = GrupoPostulante::query()
            ->with(['postulante.persona'])
            ->where('grupo_id', $grupoMateria->grupo_id);

        if ($ids !== []) {
            $query->whereIn('postulante_id', $ids);
        }

        $postulantesGrupo = $query->get();

        if ($postulantesGrupo->isEmpty()) {
            throw new RuntimeException('No existen postulantes asignados al grupo seleccionado.', 422);
        }

        if ($ids !== [] && $postulantesGrupo->count() !== count($ids)) {
            throw new RuntimeException('Uno de los postulantes enviados no pertenece al grupo seleccionado.', 422);
        }

        foreach ($postulantesGrupo as $item) {
            if (! $item->postulante) {
                throw new RuntimeException('Uno de los postulantes enviados no existe.', 422);
            }

            if ((int) $item->postulante->gestion_id !== (int) $grupoMateria->grupo->gestion_id) {
                throw new RuntimeException('El postulante no pertenece a la gestion del grupo seleccionado.', 422);
            }

            if ($item->postulante->estado !== 'HABILITADO') {
                throw new RuntimeException('Solo se pueden registrar notas a postulantes habilitados.', 422);
            }
        }

        return $postulantesGrupo->sortBy(fn (GrupoPostulante $item) => $item->postulante->persona?->apellido_paterno ?? '');
    }

    public function validarEvaluacionActiva(
        int $evaluacionConfigId,
        ?int $gestionId = null,
        ?GrupoMateria $grupoMateria = null,
        bool $requiereActiva = true
    ): EvaluacionConfig {
        $evaluacion = EvaluacionConfig::query()
            ->with($this->relations())
            ->withCount('calificaciones')
            ->find($evaluacionConfigId);

        if (! $evaluacion) {
            throw new RuntimeException('Evaluacion no encontrada.', 404);
        }

        if ($gestionId && (int) $evaluacion->gestion_id !== (int) $gestionId) {
            throw new RuntimeException('La evaluacion no pertenece a la gestion seleccionada.', 422);
        }

        if ($grupoMateria && (int) $evaluacion->gestion_materia_id !== (int) $grupoMateria->gestion_materia_id) {
            throw new RuntimeException('La evaluacion no corresponde a la materia del grupo seleccionado.', 422);
        }

        if ($requiereActiva && $evaluacion->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden registrar notas en evaluaciones activas.', 422);
        }

        return $evaluacion;
    }

    public function validarPuntaje(float $nota): void
    {
        if ($nota < 0 || $nota > 100) {
            throw new RuntimeException('La nota debe estar entre 0 y 100.', 422);
        }
    }

    public function guardarCalificaciones(array $data, int $actorId, array $roles, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestionEvaluacion((int) $data['gestion_id'], false);
        $grupoMateria = $this->validarGrupoMateria((int) $data['grupo_materia_id'], $gestion->id);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            $this->validarAccesoDocente($actorId, $gestion->id, $grupoMateria->id);
        }

        $evaluacion = $this->validarEvaluacionActiva(
            (int) $data['evaluacion_config_id'],
            $gestion->id,
            $grupoMateria
        );

        $payloadCalificaciones = collect($data['calificaciones'] ?? []);

        if ($payloadCalificaciones->count() !== $payloadCalificaciones->pluck('postulante_id')->unique()->count()) {
            throw new RuntimeException('No se puede repetir el mismo postulante dentro del mismo lote.', 422);
        }

        $postulantesGrupo = $this->validarPostulantesGrupo(
            $grupoMateria,
            $payloadCalificaciones->pluck('postulante_id')->all()
        )->keyBy('postulante_id');

        $antes = [];
        $despues = [];
        $creadas = 0;
        $actualizadas = 0;

        DB::transaction(function () use (
            $payloadCalificaciones,
            $postulantesGrupo,
            $gestion,
            $evaluacion,
            $actorId,
            &$antes,
            &$despues,
            &$creadas,
            &$actualizadas
        ) {
            foreach ($payloadCalificaciones as $item) {
                if (! $postulantesGrupo->has((int) $item['postulante_id'])) {
                    throw new RuntimeException('El postulante no pertenece al grupo o materia seleccionados.', 422);
                }

                $nota = round((float) $item['nota'], 2);
                $this->validarPuntaje($nota);

                $calificacion = Calificacion::query()->firstOrNew([
                    'evaluacion_config_id' => $evaluacion->id,
                    'postulante_id' => (int) $item['postulante_id'],
                ]);

                if ($calificacion->exists) {
                    $antes[] = [
                        'id' => $calificacion->id,
                        'postulante_id' => $calificacion->postulante_id,
                        'nota' => (float) $calificacion->nota,
                    ];
                    $actualizadas++;
                } else {
                    $creadas++;
                }

                $calificacion->fill([
                    'gestion_id' => $gestion->id,
                    'nota' => $nota,
                    'registrado_por_usuario_id' => $actorId,
                ]);
                $calificacion->save();

                $despues[] = [
                    'id' => $calificacion->id,
                    'postulante_id' => $calificacion->postulante_id,
                    'nota' => (float) $calificacion->nota,
                ];
            }
        });

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'CALIFICACION',
            $evaluacion->id,
            'Calificaciones registradas o corregidas correctamente.',
            $antes === [] ? null : $antes,
            [
                'evaluacion_config_id' => $evaluacion->id,
                'creadas' => $creadas,
                'actualizadas' => $actualizadas,
                'detalle' => $despues,
            ],
            $ipOrigen
        );

        return [
            'resumen' => [
                'creadas' => $creadas,
                'actualizadas' => $actualizadas,
                'total' => $creadas + $actualizadas,
            ],
            'detalle' => $this->consultarNotas([
                'gestion_id' => $gestion->id,
                'grupo_materia_id' => $grupoMateria->id,
                'evaluacion_config_id' => $evaluacion->id,
            ], $actorId, $roles),
        ];
    }

    public function registrarBitacora(
        int $actorId,
        string $accion,
        string $tablaAfectada,
        int $registroId,
        string $descripcion,
        $datosAntes = null,
        $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            $accion,
            $tablaAfectada,
            $registroId,
            'EVALUACION',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarEvaluacion(int $id): EvaluacionConfig
    {
        $evaluacion = EvaluacionConfig::query()
            ->with($this->relations())
            ->withCount('calificaciones')
            ->find($id);

        if (! $evaluacion) {
            throw new RuntimeException('Evaluacion no encontrada.', 404);
        }

        return $evaluacion;
    }

    private function validarDuplicadoEvaluacion(
        int $gestionId,
        int $gestionMateriaId,
        int $numeroEvaluacion,
        ?int $evaluacionId = null
    ): void {
        $query = EvaluacionConfig::query()
            ->where('gestion_id', $gestionId)
            ->where('gestion_materia_id', $gestionMateriaId)
            ->where('numero_evaluacion', $numeroEvaluacion);

        if ($evaluacionId) {
            $query->where('id', '!=', $evaluacionId);
        }

        if ($query->exists()) {
            throw new RuntimeException('Ya existe ese numero de evaluacion para la materia seleccionada.', 422);
        }
    }

    private function validarPonderacionTotalMateria(
        int $gestionMateriaId,
        float $ponderacion,
        ?int $evaluacionId = null,
        string $estado = 'ACTIVO'
    ): void {
        // Se permite configurar por partes, pero no superar el 100% por materia.
        if ($estado !== 'ACTIVO') {
            return;
        }

        $ponderacionActual = (float) EvaluacionConfig::query()
            ->where('gestion_materia_id', $gestionMateriaId)
            ->where('estado', 'ACTIVO')
            ->when($evaluacionId, fn ($query) => $query->where('id', '!=', $evaluacionId))
            ->sum('ponderacion');

        if (($ponderacionActual + $ponderacion) > 100.01) {
            throw new RuntimeException('La ponderacion total de la materia no puede superar 100.', 422);
        }
    }

    private function obtenerGruposCatalogo(int $usuarioId, array $roles): array
    {
        $query = GrupoMateria::query()
            ->with([
                'grupo.gestion',
                'gestionMateria.materia',
                'gestionMateria.evaluacionesConfig' => fn ($subQuery) => $subQuery->orderBy('numero_evaluacion'),
            ])
            ->whereHas('grupo', function ($subQuery) {
                $subQuery
                    ->where('estado', 'ACTIVO')
                    ->whereHas('gestion', fn ($gestionQuery) => $gestionQuery->where('estado', '!=', 'CERRADA'));
            })
            ->whereHas('gestionMateria', function ($subQuery) {
                $subQuery
                    ->where('estado', 'ACTIVO')
                    ->whereHas('materia', fn ($materiaQuery) => $materiaQuery->where('estado', 'ACTIVO'));
            });

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            $docente = $this->obtenerDocenteAutenticado($usuarioId);

            $query->whereHas('asignacionesAcademicas', function ($subQuery) use ($docente) {
                $subQuery
                    ->where('estado', 'ACTIVO')
                    ->whereHas('docenteGestion', fn ($docenteQuery) => $docenteQuery->where('docente_id', $docente->id));
            });
        }

        return $query
            ->get()
            ->groupBy('grupo_id')
            ->map(function (Collection $items) {
                /** @var GrupoMateria $primero */
                $primero = $items->first();

                return [
                    'id' => $primero->grupo->id,
                    'gestion_id' => $primero->grupo->gestion_id,
                    'codigo' => $primero->grupo->codigo,
                    'nombre' => $primero->grupo->nombre,
                    'estado' => $primero->grupo->estado,
                    'gestion' => [
                        'id' => $primero->grupo->gestion->id,
                        'codigo' => $primero->grupo->gestion->codigo,
                        'nombre' => $primero->grupo->gestion->nombre,
                        'estado' => $primero->grupo->gestion->estado,
                    ],
                    'grupo_materias' => $items
                        ->map(function (GrupoMateria $grupoMateria) {
                            return [
                                'id' => $grupoMateria->id,
                                'gestion_materia_id' => $grupoMateria->gestion_materia_id,
                                'materia_id' => $grupoMateria->gestionMateria->materia->id,
                                'codigo' => $grupoMateria->gestionMateria->materia->codigo,
                                'nombre' => $grupoMateria->gestionMateria->materia->nombre,
                                'evaluaciones' => $grupoMateria->gestionMateria->evaluacionesConfig
                                    ->map(fn (EvaluacionConfig $evaluacion) => $this->mapEvaluacion($evaluacion))
                                    ->values()
                                    ->all(),
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function obtenerDocenteAutenticado(int $usuarioId): Docente
    {
        $usuario = Usuario::query()->find($usuarioId);

        if (! $usuario) {
            throw new RuntimeException('Usuario no encontrado.', 404);
        }

        $docente = Docente::query()->where('persona_id', $usuario->persona_id)->first();

        if (! $docente) {
            throw new RuntimeException('El usuario autenticado no esta vinculado a un docente.', 403);
        }

        if ($docente->estado !== 'ACTIVO') {
            throw new RuntimeException('El docente autenticado no se encuentra activo.', 403);
        }

        return $docente;
    }

    private function normalizarIds(array $ids): array
    {
        return array_values(array_unique(array_map(
            static fn ($id) => (int) $id,
            array_filter($ids, static fn ($id) => (int) $id > 0)
        )));
    }

    private function relations(): array
    {
        return [
            'gestion',
            'gestionMateria.materia',
        ];
    }

    private function mapEvaluacion(EvaluacionConfig $evaluacion): array
    {
        return [
            'id' => $evaluacion->id,
            'gestion_id' => $evaluacion->gestion_id,
            'gestion_materia_id' => $evaluacion->gestion_materia_id,
            'numero_evaluacion' => $evaluacion->numero_evaluacion,
            'nombre' => $evaluacion->nombre,
            'ponderacion' => (float) $evaluacion->ponderacion,
            'estado' => $evaluacion->estado,
            'calificaciones_registradas' => $evaluacion->calificaciones_count ?? null,
            'gestion' => $evaluacion->gestion ? [
                'id' => $evaluacion->gestion->id,
                'codigo' => $evaluacion->gestion->codigo,
                'nombre' => $evaluacion->gestion->nombre,
                'estado' => $evaluacion->gestion->estado,
            ] : null,
            'materia' => $evaluacion->gestionMateria?->materia ? [
                'id' => $evaluacion->gestionMateria->materia->id,
                'codigo' => $evaluacion->gestionMateria->materia->codigo,
                'nombre' => $evaluacion->gestionMateria->materia->nombre,
            ] : null,
            'creado_en' => optional($evaluacion->creado_en)->toISOString(),
        ];
    }
}
