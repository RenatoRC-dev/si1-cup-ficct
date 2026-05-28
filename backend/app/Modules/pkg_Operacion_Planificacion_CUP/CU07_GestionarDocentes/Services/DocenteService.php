<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Services;

use App\Models\AsignacionAcademica;
use App\Models\Docente;
use App\Models\DocenteEspecialidad;
use App\Models\DocenteGestion;
use App\Models\DocenteMateria;
use App\Models\EspecialidadCargo;
use App\Models\Gestion;
use App\Models\Materia;
use App\Models\Persona;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocenteService
{
    public function listarDocentes(): array
    {
        return Docente::query()
            ->select('DOCENTE.*')
            ->join('PERSONA as persona', 'persona.id', '=', 'DOCENTE.persona_id')
            ->with([
                'persona',
                'docenteEspecialidades.especialidadCargo',
                'docenteMaterias.materia',
                'docentesGestion.gestion',
            ])
            ->orderBy('persona.apellido_paterno')
            ->orderBy('persona.apellido_materno')
            ->orderBy('persona.nombres')
            ->get()
            ->map(fn (Docente $docente) => $this->mapDocente($docente))
            ->all();
    }

    public function crearDocente(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarDocente($data);

        $docente = DB::transaction(function () use ($data) {
            $estado = $data['estado'] ?? 'ACTIVO';

            $persona = Persona::query()->create([
                'ci' => trim($data['ci']),
                'nombres' => trim($data['nombres']),
                'apellido_paterno' => trim($data['apellido_paterno']),
                'apellido_materno' => trim($data['apellido_materno']),
                'sexo' => $data['sexo'],
                'telefono' => $data['telefono'] ?? null,
                'correo' => trim($data['correo']),
                'estado' => $estado,
            ]);

            return Docente::query()->create([
                'persona_id' => $persona->id,
                'codigo_docente' => trim($data['codigo_docente']),
                'estado' => $estado,
            ]);
        });

        $docente->load([
            'persona',
            'docenteEspecialidades.especialidadCargo',
            'docenteMaterias.materia',
            'docentesGestion.gestion',
        ]);

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'DOCENTE',
            $docente->id,
            'Docente registrado correctamente.',
            null,
            $this->mapDocente($docente),
            $ipOrigen
        );

        return $this->mapDocente($docente);
    }

    public function actualizarDocente(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $docente = $this->buscarDocente($id);
        $this->validarDocente($data, $docente);
        $antes = $this->mapDocente($docente);

        DB::transaction(function () use ($docente, $data) {
            // El estado se cambia desde su endpoint propio para aplicar las reglas de negocio.
            $docente->persona->update([
                'ci' => array_key_exists('ci', $data) ? trim($data['ci']) : $docente->persona->ci,
                'nombres' => array_key_exists('nombres', $data) ? trim($data['nombres']) : $docente->persona->nombres,
                'apellido_paterno' => array_key_exists('apellido_paterno', $data) ? trim($data['apellido_paterno']) : $docente->persona->apellido_paterno,
                'apellido_materno' => array_key_exists('apellido_materno', $data) ? trim($data['apellido_materno']) : $docente->persona->apellido_materno,
                'sexo' => $data['sexo'] ?? $docente->persona->sexo,
                'telefono' => array_key_exists('telefono', $data) ? $data['telefono'] : $docente->persona->telefono,
                'correo' => array_key_exists('correo', $data) ? trim($data['correo']) : $docente->persona->correo,
            ]);

            $docente->update([
                'codigo_docente' => array_key_exists('codigo_docente', $data) ? trim($data['codigo_docente']) : $docente->codigo_docente,
            ]);
        });

        $docente->refresh()->load([
            'persona',
            'docenteEspecialidades.especialidadCargo',
            'docenteMaterias.materia',
            'docentesGestion.gestion',
        ]);

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'DOCENTE',
            $docente->id,
            'Docente actualizado correctamente.',
            $antes,
            $this->mapDocente($docente),
            $ipOrigen
        );

        return $this->mapDocente($docente);
    }

    public function obtenerDetalleDocente(int $id): array
    {
        return $this->mapDocente($this->buscarDocente($id));
    }

    public function cambiarEstadoDocente(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de docente no valido.', 422);
        }

        $docente = $this->buscarDocente($id);
        $this->validarCambioEstadoDocente($docente, $estado);
        $antes = $this->mapDocente($docente);

        DB::transaction(function () use ($docente, $estado) {
            $docente->persona->update(['estado' => $estado]);
            $docente->update(['estado' => $estado]);
        });

        $docente->refresh()->load([
            'persona',
            'docenteEspecialidades.especialidadCargo',
            'docenteMaterias.materia',
            'docentesGestion.gestion',
        ]);

        $despues = $this->mapDocente($docente);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'DOCENTE',
            $docente->id,
            'Estado del docente actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapDocente($docente);
    }

    public function guardarPerfilAcademico(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $docente = $this->buscarDocente($id);
        [$especialidadIds, $materiaIds] = $this->validarPerfilAcademico($docente, $data);
        $antes = $this->mapDocente($docente);

        DB::transaction(function () use ($docente, $especialidadIds, $materiaIds) {
            DocenteEspecialidad::query()->where('docente_id', $docente->id)->delete();
            DocenteMateria::query()->where('docente_id', $docente->id)->delete();

            foreach ($especialidadIds as $especialidadId) {
                DocenteEspecialidad::query()->create([
                    'docente_id' => $docente->id,
                    'especialidad_cargo_id' => $especialidadId,
                    'creado_en' => now(),
                ]);
            }

            foreach ($materiaIds as $materiaId) {
                DocenteMateria::query()->create([
                    'docente_id' => $docente->id,
                    'materia_id' => $materiaId,
                    'creado_en' => now(),
                ]);
            }
        });

        $docente->refresh()->load([
            'persona',
            'docenteEspecialidades.especialidadCargo',
            'docenteMaterias.materia',
            'docentesGestion.gestion',
        ]);

        $despues = $this->mapDocente($docente);
        $despues['accion_logica'] = 'GUARDAR_PERFIL_ACADEMICO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'DOCENTE',
            $docente->id,
            'Perfil academico del docente actualizado.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapDocente($docente);
    }

    public function guardarContratacion(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $docente = $this->buscarDocente($id);
        $gestion = $this->validarContratacion($docente, $data);

        $contratacion = DocenteGestion::query()->create([
            'docente_id' => $docente->id,
            'gestion_id' => $gestion->id,
            'estado_contratacion' => 'CONTRATADO',
            'max_grupos_asignables' => (int) $data['max_grupos_asignables'],
            'fecha_contratacion' => $data['fecha_contratacion'] ?? now()->format('Y-m-d'),
            'observacion' => $data['observacion'] ?? null,
            'creado_en' => now(),
        ]);

        $docente->refresh()->load([
            'persona',
            'docenteEspecialidades.especialidadCargo',
            'docenteMaterias.materia',
            'docentesGestion.gestion',
        ]);

        $despues = $this->mapDocente($docente);
        $despues['accion_logica'] = 'CONTRATAR_DOCENTE';
        $despues['contratacion_registrada'] = [
            'id' => $contratacion->id,
            'gestion_id' => $gestion->id,
            'estado_contratacion' => $contratacion->estado_contratacion,
        ];

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'DOCENTE_GESTION',
            $contratacion->id,
            'Docente contratado para la gestion seleccionada.',
            null,
            $despues,
            $ipOrigen
        );

        return $this->mapDocente($docente);
    }

    public function listarCatalogos(): array
    {
        return [
            'materias' => Materia::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'gestiones' => Gestion::query()
                ->where('estado', '!=', 'CERRADA')
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'especialidades' => EspecialidadCargo::query()
                ->where('estado', 'ACTIVO')
                ->where('tipo', 'ESPECIALIDAD')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo', 'estado'])
                ->toArray(),
        ];
    }

    public function validarDocente(array $data, ?Docente $docente = null): void
    {
        $personaId = $docente?->persona?->id;

        if (array_key_exists('ci', $data)) {
            $ci = trim($data['ci']);
            $query = Persona::query()->whereRaw('UPPER(ci) = ?', [mb_strtoupper($ci)]);

            if ($personaId) {
                $query->where('id', '!=', $personaId);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe una persona con el mismo CI.', 422);
            }
        }

        if (array_key_exists('correo', $data)) {
            $correo = trim($data['correo']);
            $query = Persona::query()->whereRaw('LOWER(correo) = ?', [mb_strtolower($correo)]);

            if ($personaId) {
                $query->where('id', '!=', $personaId);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe una persona con el mismo correo.', 422);
            }
        }

        if (array_key_exists('codigo_docente', $data)) {
            $codigo = trim($data['codigo_docente']);
            $query = Docente::query()->whereRaw('UPPER(codigo_docente) = ?', [mb_strtoupper($codigo)]);

            if ($docente) {
                $query->where('id', '!=', $docente->id);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe un docente con el mismo codigo.', 422);
            }
        }
    }

    public function validarPerfilAcademico(Docente $docente, array $data): array
    {
        $especialidadIds = $this->normalizarIds($data['especialidad_ids'] ?? []);
        $materiaIds = $this->normalizarIds($data['materia_ids'] ?? []);

        if ($especialidadIds !== []) {
            $especialidadesValidas = EspecialidadCargo::query()
                ->whereIn('id', $especialidadIds)
                ->where('estado', 'ACTIVO')
                ->where('tipo', 'ESPECIALIDAD')
                ->count();

            if ($especialidadesValidas !== count($especialidadIds)) {
                throw new RuntimeException('Solo se pueden asignar especialidades activas y validas para docentes.', 422);
            }
        }

        if ($materiaIds !== []) {
            $materiasValidas = Materia::query()
                ->whereIn('id', $materiaIds)
                ->where('estado', 'ACTIVO')
                ->count();

            if ($materiasValidas !== count($materiaIds)) {
                throw new RuntimeException('Solo se pueden asignar materias activas como compatibles.', 422);
            }
        }

        return [$especialidadIds, $materiaIds];
    }

    public function validarContratacion(Docente $docente, array $data): Gestion
    {
        if ($docente->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se puede contratar docentes activos.', 422);
        }

        // La contratacion debe servir luego para asignar materias reales al docente.
        $tieneMateriasCompatiblesActivas = DocenteMateria::query()
            ->where('docente_id', $docente->id)
            ->whereHas('materia', fn ($query) => $query->where('estado', 'ACTIVO'))
            ->exists();

        if (! $tieneMateriasCompatiblesActivas) {
            throw new RuntimeException('No se puede contratar el docente porque no tiene materias compatibles activas.', 422);
        }

        $gestion = Gestion::query()->find((int) $data['gestion_id']);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada.', 404);
        }

        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se puede contratar un docente en una gestion cerrada.', 422);
        }

        $maxGrupos = (int) $data['max_grupos_asignables'];

        if ($maxGrupos < 1 || $maxGrupos > 4) {
            throw new RuntimeException('El maximo de grupos asignables debe estar entre 1 y 4.', 422);
        }

        if (DocenteGestion::query()
            ->where('docente_id', $docente->id)
            ->where('gestion_id', $gestion->id)
            ->exists()) {
            throw new RuntimeException('El docente ya fue contratado para esta gestion.', 422);
        }

        return $gestion;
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

    private function buscarDocente(int $id): Docente
    {
        $docente = Docente::query()
            ->with([
                'persona',
                'docenteEspecialidades.especialidadCargo',
                'docenteMaterias.materia',
                'docentesGestion.gestion',
            ])
            ->find($id);

        if (! $docente) {
            throw new RuntimeException('Docente no encontrado.', 404);
        }

        return $docente;
    }

    private function validarCambioEstadoDocente(Docente $docente, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        $tieneContratacionVigente = DocenteGestion::query()
            ->where('docente_id', $docente->id)
            ->where('estado_contratacion', 'CONTRATADO')
            ->whereHas('gestion', fn ($query) => $query->where('estado', '!=', 'CERRADA'))
            ->exists();

        if ($tieneContratacionVigente) {
            throw new RuntimeException('No se puede inactivar el docente porque está contratado en una gestión vigente.', 422);
        }

        // Evitamos dejar asignaciones activas con un docente inactivo.
        $docenteGestionIds = DocenteGestion::query()
            ->where('docente_id', $docente->id)
            ->pluck('id');

        if ($docenteGestionIds->isEmpty()) {
            return;
        }

        $tieneAsignacionesActivas = AsignacionAcademica::query()
            ->whereIn('docente_gestion_id', $docenteGestionIds)
            ->where('estado', 'ACTIVO')
            ->exists();

        if ($tieneAsignacionesActivas) {
            throw new RuntimeException('No se puede inactivar el docente porque tiene asignaciones académicas activas.', 422);
        }
    }

    private function normalizarIds(array $ids): array
    {
        return array_values(
            array_unique(
                array_map(
                    static fn ($id) => (int) $id,
                    array_filter($ids, static fn ($id) => (int) $id > 0)
                )
            )
        );
    }

    private function mapDocente(Docente $docente): array
    {
        $especialidades = $docente->docenteEspecialidades
            ->filter(fn (DocenteEspecialidad $item) => $item->especialidadCargo)
            ->sortBy(fn (DocenteEspecialidad $item) => $item->especialidadCargo->nombre)
            ->map(fn (DocenteEspecialidad $item) => [
                'id' => $item->id,
                'especialidad_cargo_id' => $item->especialidad_cargo_id,
                'nombre' => $item->especialidadCargo->nombre,
                'tipo' => $item->especialidadCargo->tipo,
                'estado' => $item->especialidadCargo->estado,
            ])
            ->values()
            ->all();

        $materias = $docente->docenteMaterias
            ->filter(fn (DocenteMateria $item) => $item->materia)
            ->sortBy(fn (DocenteMateria $item) => $item->materia->nombre)
            ->map(fn (DocenteMateria $item) => [
                'id' => $item->id,
                'materia_id' => $item->materia_id,
                'codigo' => $item->materia->codigo,
                'nombre' => $item->materia->nombre,
                'estado' => $item->materia->estado,
            ])
            ->values()
            ->all();

        $contrataciones = $docente->docentesGestion
            ->filter(fn (DocenteGestion $item) => $item->gestion)
            ->sortByDesc(fn (DocenteGestion $item) => $item->id)
            ->map(fn (DocenteGestion $item) => [
                'id' => $item->id,
                'gestion_id' => $item->gestion_id,
                'estado_contratacion' => $item->estado_contratacion,
                'max_grupos_asignables' => $item->max_grupos_asignables,
                'fecha_contratacion' => optional($item->fecha_contratacion)->format('Y-m-d'),
                'observacion' => $item->observacion,
                'gestion' => [
                    'id' => $item->gestion->id,
                    'codigo' => $item->gestion->codigo,
                    'nombre' => $item->gestion->nombre,
                    'estado' => $item->gestion->estado,
                ],
            ])
            ->values()
            ->all();

        return [
            'id' => $docente->id,
            'persona_id' => $docente->persona_id,
            'codigo_docente' => $docente->codigo_docente,
            'estado' => $docente->estado,
            'nombre_completo' => $docente->persona
                ? trim(implode(' ', array_filter([
                    $docente->persona->nombres,
                    $docente->persona->apellido_paterno,
                    $docente->persona->apellido_materno,
                ])))
                : null,
            'persona' => $docente->persona ? [
                'id' => $docente->persona->id,
                'ci' => $docente->persona->ci,
                'nombres' => $docente->persona->nombres,
                'apellido_paterno' => $docente->persona->apellido_paterno,
                'apellido_materno' => $docente->persona->apellido_materno,
                'sexo' => $docente->persona->sexo,
                'telefono' => $docente->persona->telefono,
                'correo' => $docente->persona->correo,
                'estado' => $docente->persona->estado,
            ] : null,
            'especialidades' => $especialidades,
            'materias_compatibles' => $materias,
            'contrataciones' => $contrataciones,
            'cantidad_especialidades' => count($especialidades),
            'cantidad_materias_compatibles' => count($materias),
            'cantidad_contrataciones' => count($contrataciones),
            'creado_en' => optional($docente->creado_en)->toISOString(),
            'actualizado_en' => optional($docente->actualizado_en)->toISOString(),
        ];
    }
}
