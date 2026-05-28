<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Services;

use App\Models\AsignacionAcademica;
use App\Models\Aula;
use App\Models\BloqueHorario;
use App\Models\Docente;
use App\Models\DocenteGestion;
use App\Models\DocenteMateria;
use App\Models\Gestion;
use App\Models\Grupo;
use App\Models\GrupoMateria;
use App\Models\Usuario;
use App\Support\Helpers\BitacoraHelper;
use RuntimeException;

class AsignacionAcademicaService
{
    public function listarAsignaciones(): array
    {
        return AsignacionAcademica::query()
            ->with($this->relations())
            ->orderByDesc('id')
            ->get()
            ->map(fn (AsignacionAcademica $asignacion) => $this->mapAsignacion($asignacion))
            ->all();
    }

    public function crearAsignacion(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $payload = $this->validarAsignacion($data);

        $asignacion = AsignacionAcademica::query()->create([
            'gestion_id' => $payload['gestion_id'],
            'grupo_materia_id' => $payload['grupo_materia_id'],
            'docente_gestion_id' => $payload['docente_gestion_id'],
            'aula_id' => $payload['aula_id'],
            'bloque_horario_id' => $payload['bloque_horario_id'],
            'dia_semana' => $payload['dia_semana'],
            'fecha_inicio' => $payload['fecha_inicio'],
            'fecha_fin' => $payload['fecha_fin'],
            'estado' => 'ACTIVO',
        ]);

        $asignacion->load($this->relations());

        $despues = $this->mapAsignacion($asignacion);
        $despues['accion_logica'] = 'CREAR_ASIGNACION_ACADEMICA';

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'ASIGNACION_ACADEMICA',
            $asignacion->id,
            'Asignacion academica registrada correctamente.',
            null,
            $despues,
            $ipOrigen
        );

        return $this->mapAsignacion($asignacion);
    }

    public function actualizarAsignacion(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $asignacion = $this->buscarAsignacion($id);
        $payload = $this->validarAsignacion($data, $asignacion);
        $antes = $this->mapAsignacion($asignacion);

        $asignacion->update([
            'gestion_id' => $payload['gestion_id'],
            'grupo_materia_id' => $payload['grupo_materia_id'],
            'docente_gestion_id' => $payload['docente_gestion_id'],
            'aula_id' => $payload['aula_id'],
            'bloque_horario_id' => $payload['bloque_horario_id'],
            'dia_semana' => $payload['dia_semana'],
            'fecha_inicio' => $payload['fecha_inicio'],
            'fecha_fin' => $payload['fecha_fin'],
        ]);

        $asignacion->refresh()->load($this->relations());

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'ASIGNACION_ACADEMICA',
            $asignacion->id,
            'Asignacion academica actualizada correctamente.',
            $antes,
            $this->mapAsignacion($asignacion),
            $ipOrigen
        );

        return $this->mapAsignacion($asignacion);
    }

    public function obtenerDetalleAsignacion(int $id): array
    {
        return $this->mapAsignacion($this->buscarAsignacion($id));
    }

    public function cambiarEstadoAsignacion(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de asignacion academica no valido.', 422);
        }

        $asignacion = $this->buscarAsignacion($id);
        $antes = $this->mapAsignacion($asignacion);

        if ($estado === 'ACTIVO') {
            $this->validarAsignacion([], $asignacion, $estado);
        }

        $asignacion->update(['estado' => $estado]);
        $asignacion->refresh()->load($this->relations());

        $despues = $this->mapAsignacion($asignacion);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'ASIGNACION_ACADEMICA',
            $asignacion->id,
            'Estado de la asignacion academica actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapAsignacion($asignacion);
    }

    public function consultarHorarioDocente(int $docenteId): array
    {
        $docente = Docente::query()
            ->with('persona')
            ->find($docenteId);

        if (! $docente) {
            throw new RuntimeException('Docente no encontrado.', 404);
        }

        $asignaciones = AsignacionAcademica::query()
            ->with($this->relations())
            ->where('estado', 'ACTIVO')
            ->whereHas('docenteGestion', fn ($query) => $query->where('docente_id', $docente->id))
            ->orderBy('dia_semana')
            ->orderBy('bloque_horario_id')
            ->get();

        return [
            'docente' => [
                'id' => $docente->id,
                'codigo_docente' => $docente->codigo_docente,
                'estado' => $docente->estado,
                'nombre_completo' => $docente->persona
                    ? trim(implode(' ', array_filter([
                        $docente->persona->nombres,
                        $docente->persona->apellido_paterno,
                        $docente->persona->apellido_materno,
                    ])))
                    : null,
            ],
            'asignaciones' => $asignaciones->map(fn (AsignacionAcademica $item) => $this->mapAsignacion($item))->all(),
        ];
    }

    public function consultarHorarioPropioDocente(int $usuarioId): array
    {
        $usuario = Usuario::query()->find($usuarioId);

        if (! $usuario) {
            throw new RuntimeException('Usuario no encontrado.', 404);
        }

        $docente = Docente::query()->where('persona_id', $usuario->persona_id)->first();

        if (! $docente) {
            throw new RuntimeException('El usuario autenticado no esta vinculado a un docente.', 404);
        }

        return $this->consultarHorarioDocente($docente->id);
    }

    public function consultarAsignacionGrupo(int $grupoId): array
    {
        $grupo = $this->validarGrupo($grupoId);
        $asignaciones = AsignacionAcademica::query()
            ->with($this->relations())
            ->where('gestion_id', $grupo->gestion_id)
            ->whereHas('grupoMateria', fn ($query) => $query->where('grupo_id', $grupo->id))
            ->orderBy('dia_semana')
            ->orderBy('bloque_horario_id')
            ->get();

        return [
            'grupo' => [
                'id' => $grupo->id,
                'codigo' => $grupo->codigo,
                'nombre' => $grupo->nombre,
                'estado' => $grupo->estado,
                'gestion_id' => $grupo->gestion_id,
            ],
            'asignaciones' => $asignaciones->map(fn (AsignacionAcademica $item) => $this->mapAsignacion($item))->all(),
        ];
    }

    public function listarCatalogos(): array
    {
        return [
            'grupos' => Grupo::query()
                ->with(['gestion', 'grupoMaterias.gestionMateria.materia'])
                ->where('estado', 'ACTIVO')
                ->whereHas('gestion', fn ($query) => $query->where('estado', '!=', 'CERRADA'))
                ->orderByDesc('id')
                ->get()
                ->map(fn (Grupo $grupo) => [
                    'id' => $grupo->id,
                    'gestion_id' => $grupo->gestion_id,
                    'codigo' => $grupo->codigo,
                    'nombre' => $grupo->nombre,
                    'estado' => $grupo->estado,
                    'gestion' => $grupo->gestion ? [
                        'id' => $grupo->gestion->id,
                        'codigo' => $grupo->gestion->codigo,
                        'nombre' => $grupo->gestion->nombre,
                        'estado' => $grupo->gestion->estado,
                    ] : null,
                    'grupo_materias' => $grupo->grupoMaterias
                        ->filter(fn (GrupoMateria $item) => $item->gestionMateria && $item->gestionMateria->materia)
                        ->map(fn (GrupoMateria $item) => [
                            'id' => $item->id,
                            'gestion_materia_id' => $item->gestion_materia_id,
                            'materia_id' => $item->gestionMateria->materia_id,
                            'codigo' => $item->gestionMateria->materia->codigo,
                            'nombre' => $item->gestionMateria->materia->nombre,
                        ])
                        ->values()
                        ->all(),
                ])
                ->all(),
            'docentes_gestion' => DocenteGestion::query()
                ->with(['docente.persona', 'gestion'])
                ->where('estado_contratacion', 'CONTRATADO')
                ->whereHas('docente', fn ($query) => $query->where('estado', 'ACTIVO'))
                ->whereHas('gestion', fn ($query) => $query->where('estado', '!=', 'CERRADA'))
                ->orderByDesc('id')
                ->get()
                ->map(fn (DocenteGestion $item) => [
                    'id' => $item->id,
                    'docente_id' => $item->docente_id,
                    'gestion_id' => $item->gestion_id,
                    'estado_contratacion' => $item->estado_contratacion,
                    'max_grupos_asignables' => $item->max_grupos_asignables,
                    'nombre_completo' => $item->docente?->persona
                        ? trim(implode(' ', array_filter([
                            $item->docente->persona->nombres,
                            $item->docente->persona->apellido_paterno,
                            $item->docente->persona->apellido_materno,
                        ])))
                        : null,
                ])
                ->all(),
            'aulas' => Aula::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('codigo')
                ->get(['id', 'codigo', 'capacidad', 'estado'])
                ->toArray(),
            'bloques_horarios' => BloqueHorario::query()
                ->with('turno')
                ->where('estado', 'ACTIVO')
                ->orderBy('turno_id')
                ->orderBy('hora_inicio')
                ->get()
                ->map(fn (BloqueHorario $bloque) => [
                    'id' => $bloque->id,
                    'turno_id' => $bloque->turno_id,
                    'nombre' => $bloque->nombre,
                    'hora_inicio' => substr((string) $bloque->hora_inicio, 0, 5),
                    'hora_fin' => substr((string) $bloque->hora_fin, 0, 5),
                    'turno' => $bloque->turno ? [
                        'id' => $bloque->turno->id,
                        'nombre' => $bloque->turno->nombre,
                    ] : null,
                ])
                ->all(),
        ];
    }

    public function validarAsignacion(array $data, ?AsignacionAcademica $asignacion = null, ?string $estadoObjetivo = null): array
    {
        $grupo = $this->validarGrupo((int) ($data['grupo_id'] ?? $asignacion?->grupoMateria?->grupo_id ?? 0));
        $gestion = $this->validarGestion($grupo->gestion_id);
        $grupoMateria = $this->validarGrupoMateria($grupo, (int) ($data['grupo_materia_id'] ?? $asignacion?->grupo_materia_id ?? 0));
        $docenteGestion = $this->validarDocenteContratado($gestion, (int) ($data['docente_gestion_id'] ?? $asignacion?->docente_gestion_id ?? 0));
        $this->validarMateriaDocente($grupoMateria, $docenteGestion);
        $this->validarBloque((int) ($data['bloque_horario_id'] ?? $asignacion?->bloque_horario_id ?? 0));
        $this->validarAulaDisponible($gestion, (int) ($data['aula_id'] ?? $asignacion?->aula_id ?? 0), (int) ($data['dia_semana'] ?? $asignacion?->dia_semana ?? 0), (int) ($data['bloque_horario_id'] ?? $asignacion?->bloque_horario_id ?? 0), $asignacion, $estadoObjetivo);
        $this->validarDocenteDisponible($gestion, $docenteGestion, (int) ($data['dia_semana'] ?? $asignacion?->dia_semana ?? 0), (int) ($data['bloque_horario_id'] ?? $asignacion?->bloque_horario_id ?? 0), $asignacion, $estadoObjetivo);
        $this->validarMaximoGrupos($gestion, $grupo, $docenteGestion, $asignacion, $estadoObjetivo);

        return [
            'gestion_id' => $gestion->id,
            'grupo_id' => $grupo->id,
            'grupo_materia_id' => $grupoMateria->id,
            'docente_gestion_id' => $docenteGestion->id,
            'aula_id' => (int) ($data['aula_id'] ?? $asignacion?->aula_id),
            'bloque_horario_id' => (int) ($data['bloque_horario_id'] ?? $asignacion?->bloque_horario_id),
            'dia_semana' => (int) ($data['dia_semana'] ?? $asignacion?->dia_semana),
            'fecha_inicio' => $data['fecha_inicio'] ?? $asignacion?->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $data['fecha_fin'] ?? $asignacion?->fecha_fin?->format('Y-m-d'),
        ];
    }

    public function validarGestion(int $gestionId): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada.', 404);
        }

        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se pueden registrar asignaciones en una gestion cerrada.', 422);
        }

        return $gestion;
    }

    public function validarGrupo(int $grupoId): Grupo
    {
        $grupo = Grupo::query()->with('gestion')->find($grupoId);

        if (! $grupo) {
            throw new RuntimeException('Grupo no encontrado.', 404);
        }

        if ($grupo->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden usar grupos activos para registrar asignaciones.', 422);
        }

        if ($grupo->gestion && $grupo->gestion->estado === 'CERRADA') {
            throw new RuntimeException('El grupo pertenece a una gestion cerrada.', 422);
        }

        return $grupo;
    }

    public function validarGrupoMateria(Grupo $grupo, int $grupoMateriaId): GrupoMateria
    {
        $grupoMateria = GrupoMateria::query()
            ->with('gestionMateria.materia')
            ->where('grupo_id', $grupo->id)
            ->find($grupoMateriaId);

        if (! $grupoMateria) {
            throw new RuntimeException('La materia seleccionada no pertenece al grupo.', 422);
        }

        return $grupoMateria;
    }

    public function validarDocenteContratado(Gestion $gestion, int $docenteGestionId): DocenteGestion
    {
        $docenteGestion = DocenteGestion::query()
            ->with(['docente.persona', 'gestion'])
            ->find($docenteGestionId);

        if (! $docenteGestion) {
            throw new RuntimeException('La contratacion del docente no existe.', 422);
        }

        if ((int) $docenteGestion->gestion_id !== (int) $gestion->id) {
            throw new RuntimeException('El docente no pertenece a la gestion del grupo.', 422);
        }

        if ($docenteGestion->estado_contratacion !== 'CONTRATADO') {
            throw new RuntimeException('Solo se puede asignar un docente contratado.', 422);
        }

        if ($docenteGestion->docente?->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se puede asignar un docente activo.', 422);
        }

        return $docenteGestion;
    }

    public function validarMateriaDocente(GrupoMateria $grupoMateria, DocenteGestion $docenteGestion): void
    {
        $materiaId = $grupoMateria->gestionMateria?->materia_id;

        if (! $materiaId) {
            throw new RuntimeException('La materia del grupo ya no esta disponible.', 422);
        }

        $compatible = DocenteMateria::query()
            ->where('docente_id', $docenteGestion->docente_id)
            ->where('materia_id', $materiaId)
            ->exists();

        if (! $compatible) {
            throw new RuntimeException('El docente no es compatible con la materia seleccionada.', 422);
        }
    }

    public function validarMaximoGrupos(Gestion $gestion, Grupo $grupo, DocenteGestion $docenteGestion, ?AsignacionAcademica $asignacion = null, ?string $estadoObjetivo = null): void
    {
        if (($estadoObjetivo ?? $asignacion?->estado ?? 'ACTIVO') !== 'ACTIVO') {
            return;
        }

        $gruposAsignados = AsignacionAcademica::query()
            ->where('gestion_id', $gestion->id)
            ->where('docente_gestion_id', $docenteGestion->id)
            ->where('estado', 'ACTIVO')
            ->when($asignacion, fn ($query) => $query->where('id', '!=', $asignacion->id))
            ->join('GRUPO_MATERIA as gm', 'gm.id', '=', 'ASIGNACION_ACADEMICA.grupo_materia_id')
            ->distinct()
            ->pluck('gm.grupo_id')
            ->map(fn ($value) => (int) $value)
            ->all();

        $gruposAsignados[] = $grupo->id;
        $cantidad = count(array_unique($gruposAsignados));

        if ($cantidad > (int) $docenteGestion->max_grupos_asignables) {
            throw new RuntimeException('El docente supera su maximo de grupos asignables para esta gestion.', 422);
        }
    }

    public function validarAulaDisponible(Gestion $gestion, int $aulaId, int $diaSemana, int $bloqueHorarioId, ?AsignacionAcademica $asignacion = null, ?string $estadoObjetivo = null): void
    {
        $aula = Aula::query()->find($aulaId);

        if (! $aula) {
            throw new RuntimeException('Aula no encontrada.', 422);
        }

        if ($aula->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden usar aulas activas para la asignacion academica.', 422);
        }

        if (($estadoObjetivo ?? $asignacion?->estado ?? 'ACTIVO') !== 'ACTIVO') {
            return;
        }

        $conflicto = AsignacionAcademica::query()
            ->where('gestion_id', $gestion->id)
            ->where('aula_id', $aulaId)
            ->where('dia_semana', $diaSemana)
            ->where('bloque_horario_id', $bloqueHorarioId)
            ->where('estado', 'ACTIVO');

        if ($asignacion) {
            $conflicto->where('id', '!=', $asignacion->id);
        }

        if ($conflicto->exists()) {
            throw new RuntimeException('El aula ya tiene una asignacion en ese dia y bloque horario.', 422);
        }
    }

    public function validarDocenteDisponible(Gestion $gestion, DocenteGestion $docenteGestion, int $diaSemana, int $bloqueHorarioId, ?AsignacionAcademica $asignacion = null, ?string $estadoObjetivo = null): void
    {
        if (($estadoObjetivo ?? $asignacion?->estado ?? 'ACTIVO') !== 'ACTIVO') {
            return;
        }

        $conflicto = AsignacionAcademica::query()
            ->where('gestion_id', $gestion->id)
            ->where('docente_gestion_id', $docenteGestion->id)
            ->where('dia_semana', $diaSemana)
            ->where('bloque_horario_id', $bloqueHorarioId)
            ->where('estado', 'ACTIVO');

        if ($asignacion) {
            $conflicto->where('id', '!=', $asignacion->id);
        }

        if ($conflicto->exists()) {
            throw new RuntimeException('El docente ya tiene una asignacion en ese dia y bloque horario.', 422);
        }
    }

    public function validarBloque(int $bloqueHorarioId): BloqueHorario
    {
        $bloque = BloqueHorario::query()->with('turno')->find($bloqueHorarioId);

        if (! $bloque) {
            throw new RuntimeException('Bloque horario no encontrado.', 422);
        }

        if ($bloque->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden usar bloques horarios activos.', 422);
        }

        return $bloque;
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
            'OPERACION_PLANIFICACION',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarAsignacion(int $id): AsignacionAcademica
    {
        $asignacion = AsignacionAcademica::query()
            ->with($this->relations())
            ->find($id);

        if (! $asignacion) {
            throw new RuntimeException('Asignacion academica no encontrada.', 404);
        }

        return $asignacion;
    }

    private function relations(): array
    {
        return [
            'gestion',
            'grupoMateria.grupo.gestion',
            'grupoMateria.gestionMateria.materia',
            'docenteGestion.docente.persona',
            'docenteGestion.gestion',
            'aula',
            'bloqueHorario.turno',
        ];
    }

    private function mapAsignacion(AsignacionAcademica $asignacion): array
    {
        $grupoMateria = $asignacion->grupoMateria;
        $grupo = $grupoMateria?->grupo;
        $gestionMateria = $grupoMateria?->gestionMateria;
        $materia = $gestionMateria?->materia;
        $docenteGestion = $asignacion->docenteGestion;
        $docente = $docenteGestion?->docente;
        $persona = $docente?->persona;

        return [
            'id' => $asignacion->id,
            'gestion_id' => $asignacion->gestion_id,
            'grupo_materia_id' => $asignacion->grupo_materia_id,
            'docente_gestion_id' => $asignacion->docente_gestion_id,
            'aula_id' => $asignacion->aula_id,
            'bloque_horario_id' => $asignacion->bloque_horario_id,
            'dia_semana' => $asignacion->dia_semana,
            'dia_semana_nombre' => match ((int) $asignacion->dia_semana) {
                1 => 'Lunes',
                2 => 'Martes',
                3 => 'Miercoles',
                4 => 'Jueves',
                5 => 'Viernes',
                6 => 'Sabado',
                default => 'Domingo',
            },
            'fecha_inicio' => optional($asignacion->fecha_inicio)->format('Y-m-d'),
            'fecha_fin' => optional($asignacion->fecha_fin)->format('Y-m-d'),
            'estado' => $asignacion->estado,
            'gestion' => $asignacion->gestion ? [
                'id' => $asignacion->gestion->id,
                'codigo' => $asignacion->gestion->codigo,
                'nombre' => $asignacion->gestion->nombre,
                'estado' => $asignacion->gestion->estado,
            ] : null,
            'grupo' => $grupo ? [
                'id' => $grupo->id,
                'codigo' => $grupo->codigo,
                'nombre' => $grupo->nombre,
                'estado' => $grupo->estado,
            ] : null,
            'materia' => $materia ? [
                'id' => $materia->id,
                'codigo' => $materia->codigo,
                'nombre' => $materia->nombre,
            ] : null,
            'grupo_materia' => $grupoMateria ? [
                'id' => $grupoMateria->id,
                'gestion_materia_id' => $grupoMateria->gestion_materia_id,
            ] : null,
            'docente' => $docente ? [
                'id' => $docente->id,
                'codigo_docente' => $docente->codigo_docente,
                'estado' => $docente->estado,
                'nombre_completo' => $persona
                    ? trim(implode(' ', array_filter([
                        $persona->nombres,
                        $persona->apellido_paterno,
                        $persona->apellido_materno,
                    ])))
                    : null,
                'max_grupos_asignables' => $docenteGestion?->max_grupos_asignables,
            ] : null,
            'aula' => $asignacion->aula ? [
                'id' => $asignacion->aula->id,
                'codigo' => $asignacion->aula->codigo,
                'capacidad' => $asignacion->aula->capacidad,
            ] : null,
            'bloque_horario' => $asignacion->bloqueHorario ? [
                'id' => $asignacion->bloqueHorario->id,
                'nombre' => $asignacion->bloqueHorario->nombre,
                'hora_inicio' => substr((string) $asignacion->bloqueHorario->hora_inicio, 0, 5),
                'hora_fin' => substr((string) $asignacion->bloqueHorario->hora_fin, 0, 5),
                'turno' => $asignacion->bloqueHorario->turno ? [
                    'id' => $asignacion->bloqueHorario->turno->id,
                    'nombre' => $asignacion->bloqueHorario->turno->nombre,
                ] : null,
            ] : null,
            'creado_en' => optional($asignacion->creado_en)->toISOString(),
            'actualizado_en' => optional($asignacion->actualizado_en)->toISOString(),
        ];
    }
}
