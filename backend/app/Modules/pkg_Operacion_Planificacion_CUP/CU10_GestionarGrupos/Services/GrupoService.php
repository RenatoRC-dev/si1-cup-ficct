<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Services;

use App\Models\AsignacionAcademica;
use App\Models\Gestion;
use App\Models\GestionMateria;
use App\Models\Grupo;
use App\Models\GrupoMateria;
use App\Models\GrupoPostulante;
use App\Models\Postulante;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GrupoService
{
    public function listarGrupos(): array
    {
        return Grupo::query()
            ->with([
                'gestion',
                'grupoMaterias.gestionMateria.materia',
                'grupoPostulantes.postulante.persona',
            ])
            ->withCount('grupoPostulantes')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Grupo $grupo) => $this->mapGrupo($grupo))
            ->all();
    }

    public function crearGrupo(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestion((int) $data['gestion_id']);
        $payload = $this->validarGrupo($data, $gestion);

        $grupo = Grupo::query()->create([
            'gestion_id' => $gestion->id,
            'codigo' => trim($payload['codigo']),
            'nombre' => trim($payload['nombre']),
            'capacidad_maxima' => $payload['capacidad_maxima'],
            'estado' => 'ACTIVO',
        ]);

        $grupo->load(['gestion', 'grupoMaterias.gestionMateria.materia', 'grupoPostulantes.postulante.persona']);

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'GRUPO',
            $grupo->id,
            'Grupo CUP registrado correctamente.',
            null,
            $this->mapGrupo($grupo),
            $ipOrigen
        );

        return $this->mapGrupo($grupo);
    }

    public function actualizarGrupo(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $grupo = $this->buscarGrupo($id);
        $payload = $this->validarGrupo($data, $grupo->gestion, $grupo);
        $antes = $this->mapGrupo($grupo);

        $grupo->update([
            'codigo' => array_key_exists('codigo', $payload) ? trim($payload['codigo']) : $grupo->codigo,
            'nombre' => array_key_exists('nombre', $payload) ? trim($payload['nombre']) : $grupo->nombre,
            'capacidad_maxima' => $payload['capacidad_maxima'] ?? $grupo->capacidad_maxima,
        ]);

        $grupo->refresh()->load(['gestion', 'grupoMaterias.gestionMateria.materia', 'grupoPostulantes.postulante.persona']);

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'GRUPO',
            $grupo->id,
            'Grupo CUP actualizado correctamente.',
            $antes,
            $this->mapGrupo($grupo),
            $ipOrigen
        );

        return $this->mapGrupo($grupo);
    }

    public function obtenerDetalleGrupo(int $id): array
    {
        return $this->mapGrupo($this->buscarGrupo($id));
    }

    public function cambiarEstadoGrupo(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de grupo no valido.', 422);
        }

        $grupo = $this->buscarGrupo($id);
        $this->validarCambioEstadoGrupo($grupo, $estado);
        $antes = $this->mapGrupo($grupo);

        $grupo->update(['estado' => $estado]);
        $grupo->refresh()->load(['gestion', 'grupoMaterias.gestionMateria.materia', 'grupoPostulantes.postulante.persona']);

        $despues = $this->mapGrupo($grupo);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'GRUPO',
            $grupo->id,
            'Estado del grupo actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapGrupo($grupo);
    }

    public function calcularCantidadGrupos(array $data): array
    {
        $gestion = $this->validarGestion((int) $data['gestion_id']);
        $capacidad = (int) ($data['capacidad_maxima'] ?? $gestion->capacidad_maxima_grupo);
        $this->validarCapacidad($capacidad);

        $cantidadPostulantes = array_key_exists('cantidad_postulantes', $data)
            ? (int) $data['cantidad_postulantes']
            : Postulante::query()
                ->where('gestion_id', $gestion->id)
                ->where('estado', 'HABILITADO')
                ->count();

        return [
            'gestion' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
            ],
            'cantidad_postulantes' => $cantidadPostulantes,
            'capacidad_maxima' => $capacidad,
            'grupos_requeridos' => $cantidadPostulantes === 0 ? 0 : (int) ceil($cantidadPostulantes / $capacidad),
        ];
    }

    public function asignarMateriasGrupo(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $grupo = $this->buscarGrupo($id);
        $gestionMateriaIds = $this->validarMateriasGestion($grupo, $data['gestion_materia_ids'] ?? []);
        $antes = $this->mapGrupo($grupo);

        DB::transaction(function () use ($grupo, $gestionMateriaIds) {
            GrupoMateria::query()->where('grupo_id', $grupo->id)->delete();

            foreach ($gestionMateriaIds as $gestionMateriaId) {
                GrupoMateria::query()->create([
                    'grupo_id' => $grupo->id,
                    'gestion_materia_id' => $gestionMateriaId,
                    'creado_en' => now(),
                ]);
            }
        });

        $grupo->refresh()->load(['gestion', 'grupoMaterias.gestionMateria.materia', 'grupoPostulantes.postulante.persona']);

        $despues = $this->mapGrupo($grupo);
        $despues['accion_logica'] = 'ASIGNAR_MATERIAS_GRUPO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'GRUPO_MATERIA',
            $grupo->id,
            'Materias del grupo actualizadas correctamente.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapGrupo($grupo);
    }

    public function asignarPostulantesGrupo(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $grupo = $this->buscarGrupo($id);
        $this->validarGrupoActivo($grupo);
        $postulanteIds = $this->validarPostulantesHabilitados($grupo, $data['postulante_ids'] ?? []);
        $this->validarCapacidad(count($postulanteIds), $grupo);
        $antes = $this->mapGrupo($grupo);

        DB::transaction(function () use ($grupo, $postulanteIds) {
            GrupoPostulante::query()->where('grupo_id', $grupo->id)->delete();

            foreach ($postulanteIds as $postulanteId) {
                GrupoPostulante::query()->create([
                    'grupo_id' => $grupo->id,
                    'postulante_id' => $postulanteId,
                    'fecha_asignacion' => now(),
                ]);
            }
        });

        $grupo->refresh()->load(['gestion', 'grupoMaterias.gestionMateria.materia', 'grupoPostulantes.postulante.persona']);

        $despues = $this->mapGrupo($grupo);
        $despues['accion_logica'] = 'ASIGNAR_POSTULANTE_GRUPO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'GRUPO_POSTULANTE',
            $grupo->id,
            'Postulantes del grupo actualizados correctamente.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapGrupo($grupo);
    }

    public function consultarPostulantesGrupo(int $id): array
    {
        $grupo = $this->buscarGrupo($id);

        return [
            'grupo' => $this->mapGrupo($grupo),
            'postulantes' => $this->mapPostulantesGrupo($grupo),
        ];
    }

    public function listarCatalogos(): array
    {
        return [
            'gestiones' => Gestion::query()
                ->where('estado', '!=', 'CERRADA')
                ->orderByDesc('fecha_inicio')
                ->get(['id', 'codigo', 'nombre', 'estado', 'capacidad_maxima_grupo'])
                ->toArray(),
            'materias_gestion' => GestionMateria::query()
                ->with(['gestion', 'materia'])
                ->where('estado', 'ACTIVO')
                ->whereHas('gestion', fn ($query) => $query->where('estado', '!=', 'CERRADA'))
                ->whereHas('materia', fn ($query) => $query->where('estado', 'ACTIVO'))
                ->orderByDesc('gestion_id')
                ->get()
                ->map(fn (GestionMateria $item) => [
                    'id' => $item->id,
                    'gestion_id' => $item->gestion_id,
                    'estado' => $item->estado,
                    'gestion' => $item->gestion ? [
                        'id' => $item->gestion->id,
                        'codigo' => $item->gestion->codigo,
                        'nombre' => $item->gestion->nombre,
                    ] : null,
                    'materia' => $item->materia ? [
                        'id' => $item->materia->id,
                        'codigo' => $item->materia->codigo,
                        'nombre' => $item->materia->nombre,
                    ] : null,
                ])
                ->all(),
            'postulantes_habilitados' => Postulante::query()
                ->with(['persona', 'gestion', 'grupoPostulante.grupo'])
                ->where('estado', 'HABILITADO')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Postulante $postulante) => [
                    'id' => $postulante->id,
                    'gestion_id' => $postulante->gestion_id,
                    'codigo_registro' => $postulante->codigo_registro,
                    'estado' => $postulante->estado,
                    'nombre_completo' => $postulante->persona
                        ? trim(implode(' ', array_filter([
                            $postulante->persona->nombres,
                            $postulante->persona->apellido_paterno,
                            $postulante->persona->apellido_materno,
                        ])))
                        : null,
                    'ya_asignado' => (bool) $postulante->grupoPostulante,
                    'grupo_actual' => $postulante->grupoPostulante?->grupo?->codigo,
                ])
                ->all(),
        ];
    }

    public function validarGrupo(array $data, Gestion $gestion, ?Grupo $grupo = null): array
    {
        $payload = $data;

        if (array_key_exists('codigo', $data)) {
            $codigo = trim($data['codigo']);
            $query = Grupo::query()
                ->where('gestion_id', $gestion->id)
                ->whereRaw('UPPER(codigo) = ?', [mb_strtoupper($codigo)]);

            if ($grupo) {
                $query->where('id', '!=', $grupo->id);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe un grupo con el mismo codigo en la gestion seleccionada.', 422);
            }
        }

        if (array_key_exists('nombre', $data)) {
            $nombre = trim($data['nombre']);
            $query = Grupo::query()
                ->where('gestion_id', $gestion->id)
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)]);

            if ($grupo) {
                $query->where('id', '!=', $grupo->id);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe un grupo con el mismo nombre en la gestion seleccionada.', 422);
            }
        }

        $capacidad = (int) ($data['capacidad_maxima'] ?? $grupo?->capacidad_maxima ?? $gestion->capacidad_maxima_grupo);
        $this->validarCapacidad($capacidad);

        if ($grupo && $capacidad < (int) $grupo->grupo_postulantes_count) {
            throw new RuntimeException('No se puede reducir la capacidad por debajo de los postulantes ya asignados.', 422);
        }

        $payload['capacidad_maxima'] = $capacidad;

        return $payload;
    }

    public function validarGestion(int $gestionId): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada.', 404);
        }

        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se pueden gestionar grupos en una gestion cerrada.', 422);
        }

        return $gestion;
    }

    public function validarMateriasGestion(Grupo $grupo, array $gestionMateriaIds): array
    {
        $ids = $this->normalizarIds($gestionMateriaIds);

        if ($ids === []) {
            throw new RuntimeException('Debe seleccionar al menos una materia para el grupo.', 422);
        }

        $materiasGestion = GestionMateria::query()
            ->with('materia')
            ->whereIn('id', $ids)
            ->where('gestion_id', $grupo->gestion_id)
            ->where('estado', 'ACTIVO')
            ->whereHas('materia', fn ($query) => $query->where('estado', 'ACTIVO'))
            ->get();

        if ($materiasGestion->count() !== count($ids)) {
            throw new RuntimeException('Solo se pueden asignar materias activas de la gestion del grupo.', 422);
        }

        return $ids;
    }

    public function validarPostulantesHabilitados(Grupo $grupo, array $postulanteIds): array
    {
        $ids = $this->normalizarIds($postulanteIds);

        if ($ids === []) {
            throw new RuntimeException('Debe seleccionar al menos un postulante para el grupo.', 422);
        }

        $postulantes = Postulante::query()
            ->with('grupoPostulante.grupo')
            ->whereIn('id', $ids)
            ->get();

        if ($postulantes->count() !== count($ids)) {
            throw new RuntimeException('Uno de los postulantes seleccionados no existe.', 422);
        }

        foreach ($postulantes as $postulante) {
            if ((int) $postulante->gestion_id !== (int) $grupo->gestion_id) {
                throw new RuntimeException('Todos los postulantes deben pertenecer a la misma gestion del grupo.', 422);
            }

            if ($postulante->estado !== 'HABILITADO') {
                throw new RuntimeException('Solo se pueden asignar postulantes habilitados a un grupo.', 422);
            }

            $grupoActual = $postulante->grupoPostulante?->grupo;

            if ($grupoActual && (int) $grupoActual->id !== (int) $grupo->id && $grupoActual->estado === 'ACTIVO') {
                throw new RuntimeException('Un postulante no puede pertenecer a mas de un grupo activo en la misma gestion.', 422);
            }
        }

        return $ids;
    }

    public function validarCapacidad(int $capacidad, ?Grupo $grupo = null): void
    {
        if ($grupo) {
            if ($capacidad > (int) $grupo->capacidad_maxima) {
                throw new RuntimeException('La cantidad de postulantes excede la capacidad maxima del grupo.', 422);
            }

            return;
        }

        if ($capacidad <= 0 || $capacidad > 70) {
            throw new RuntimeException('La capacidad maxima del grupo debe estar entre 1 y 70.', 422);
        }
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

    private function buscarGrupo(int $id): Grupo
    {
        $grupo = Grupo::query()
            ->with([
                'gestion',
                'grupoMaterias.gestionMateria.materia',
                'grupoPostulantes.postulante.persona',
            ])
            ->withCount('grupoPostulantes')
            ->find($id);

        if (! $grupo) {
            throw new RuntimeException('Grupo no encontrado.', 404);
        }

        return $grupo;
    }

    private function validarCambioEstadoGrupo(Grupo $grupo, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        $tieneAsignacionesActivas = AsignacionAcademica::query()
            ->where('gestion_id', $grupo->gestion_id)
            ->where('estado', 'ACTIVO')
            ->whereHas('grupoMateria', fn ($query) => $query->where('grupo_id', $grupo->id))
            ->exists();

        if ($tieneAsignacionesActivas) {
            throw new RuntimeException('No se puede inactivar el grupo porque tiene asignaciones academicas activas.', 422);
        }
    }

    private function validarGrupoActivo(Grupo $grupo): void
    {
        if ($grupo->estado !== 'ACTIVO') {
            throw new RuntimeException('No se pueden asignar postulantes a un grupo inactivo.', 422);
        }
    }

    private function normalizarIds(array $ids): array
    {
        return array_values(array_unique(array_map(
            static fn ($id) => (int) $id,
            array_filter($ids, static fn ($id) => (int) $id > 0)
        )));
    }

    private function mapGrupo(Grupo $grupo): array
    {
        $materias = $grupo->grupoMaterias
            ->filter(fn (GrupoMateria $item) => $item->gestionMateria && $item->gestionMateria->materia)
            ->map(fn (GrupoMateria $item) => [
                'id' => $item->id,
                'gestion_materia_id' => $item->gestion_materia_id,
                'materia_id' => $item->gestionMateria->materia_id,
                'codigo' => $item->gestionMateria->materia->codigo,
                'nombre' => $item->gestionMateria->materia->nombre,
                'estado' => $item->gestionMateria->estado,
            ])
            ->values()
            ->all();

        $postulantes = $this->mapPostulantesGrupo($grupo);
        $asignacionesActivas = AsignacionAcademica::query()
            ->where('gestion_id', $grupo->gestion_id)
            ->where('estado', 'ACTIVO')
            ->whereIn('grupo_materia_id', $grupo->grupoMaterias->pluck('id'))
            ->count();

        return [
            'id' => $grupo->id,
            'gestion_id' => $grupo->gestion_id,
            'codigo' => $grupo->codigo,
            'nombre' => $grupo->nombre,
            'capacidad_maxima' => $grupo->capacidad_maxima,
            'estado' => $grupo->estado,
            'cupos_ocupados' => count($postulantes),
            'cupos_disponibles' => max(0, (int) $grupo->capacidad_maxima - count($postulantes)),
            'cantidad_materias' => count($materias),
            'cantidad_asignaciones_activas' => $asignacionesActivas,
            'gestion' => $grupo->gestion ? [
                'id' => $grupo->gestion->id,
                'codigo' => $grupo->gestion->codigo,
                'nombre' => $grupo->gestion->nombre,
                'estado' => $grupo->gestion->estado,
            ] : null,
            'materias' => $materias,
            'postulantes' => $postulantes,
            'creado_en' => optional($grupo->creado_en)->toISOString(),
            'actualizado_en' => optional($grupo->actualizado_en)->toISOString(),
        ];
    }

    private function mapPostulantesGrupo(Grupo $grupo): array
    {
        return $grupo->grupoPostulantes
            ->filter(fn (GrupoPostulante $item) => $item->postulante && $item->postulante->persona)
            ->map(fn (GrupoPostulante $item) => [
                'id' => $item->id,
                'postulante_id' => $item->postulante_id,
                'fecha_asignacion' => optional($item->fecha_asignacion)->toISOString(),
                'postulante' => [
                    'id' => $item->postulante->id,
                    'codigo_registro' => $item->postulante->codigo_registro,
                    'estado' => $item->postulante->estado,
                    'nombre_completo' => trim(implode(' ', array_filter([
                        $item->postulante->persona->nombres,
                        $item->postulante->persona->apellido_paterno,
                        $item->postulante->persona->apellido_materno,
                    ]))),
                    'ci' => $item->postulante->persona->ci,
                ],
            ])
            ->values()
            ->all();
    }
}
