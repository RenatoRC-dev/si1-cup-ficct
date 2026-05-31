<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Services;

use App\Models\AsignacionAcademica;
use App\Models\Aula;
use App\Models\BloqueHorario;
use App\Models\Gestion;
use App\Models\Turno;
use App\Support\Helpers\BitacoraHelper;
use RuntimeException;

class AulaHorarioService
{
    public function listarRecursos(): array
    {
        return [
            'aulas' => $this->listarAulas(),
            'turnos' => $this->listarTurnos(),
            'bloques_horarios' => $this->listarBloques(),
        ];
    }

    public function listarAulas(): array
    {
        return Aula::query()
            ->withCount([
                'asignacionesAcademicas as asignaciones_activas_count' => fn ($query) => $query->where('estado', 'ACTIVO'),
            ])
            ->orderBy('codigo')
            ->get()
            ->map(fn (Aula $aula) => $this->mapAula($aula))
            ->all();
    }

    public function registrarAula(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarAula($data);

        $aula = Aula::query()->create([
            'codigo' => trim($data['codigo']),
            'capacidad' => (int) $data['capacidad'],
            'piso' => trim($data['piso']),
            'estado' => $data['estado'] ?? 'ACTIVO',
        ]);

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'AULA',
            $aula->id,
            'Aula registrada correctamente.',
            null,
            $this->mapAula($aula),
            $ipOrigen
        );

        return $this->mapAula($aula);
    }

    public function actualizarAula(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $aula = $this->buscarAula($id);
        $this->validarAula($data, $aula);
        $antes = $this->mapAula($aula);

        $aula->update([
            'codigo' => array_key_exists('codigo', $data) ? trim($data['codigo']) : $aula->codigo,
            'capacidad' => $data['capacidad'] ?? $aula->capacidad,
            'piso' => array_key_exists('piso', $data) ? trim($data['piso']) : $aula->piso,
        ]);

        $aula->refresh();

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'AULA',
            $aula->id,
            'Aula actualizada correctamente.',
            $antes,
            $this->mapAula($aula),
            $ipOrigen
        );

        return $this->mapAula($aula);
    }

    public function cambiarEstadoAula(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de aula no valido.', 422);
        }

        $aula = $this->buscarAula($id);
        $this->validarCambioEstadoAula($aula, $estado);
        $antes = $this->mapAula($aula);

        $aula->update(['estado' => $estado]);
        $aula->refresh();

        $despues = $this->mapAula($aula);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'AULA',
            $aula->id,
            'Estado del aula actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapAula($aula);
    }

    public function listarTurnos(): array
    {
        return Turno::query()
            ->withCount('bloquesHorario')
            ->orderByRaw("CASE nombre WHEN 'MANANA' THEN 1 WHEN 'TARDE' THEN 2 WHEN 'NOCHE' THEN 3 ELSE 4 END")
            ->get()
            ->map(fn (Turno $turno) => $this->mapTurno($turno))
            ->all();
    }

    public function registrarTurno(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarTurno($data);

        $turno = Turno::query()->create([
            'nombre' => mb_strtoupper(trim($data['nombre'])),
            'estado' => $data['estado'] ?? 'ACTIVO',
        ]);

        $despues = $this->mapTurno($turno);
        $despues['accion_logica'] = 'CREAR_TURNO';

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'TURNO',
            $turno->id,
            'Turno registrado correctamente.',
            null,
            $despues,
            $ipOrigen
        );

        return $this->mapTurno($turno);
    }

    public function cambiarEstadoTurno(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de turno no valido.', 422);
        }

        $turno = $this->buscarTurno($id);
        $this->validarCambioEstadoTurno($turno, $estado);
        $antes = $this->mapTurno($turno);

        $turno->update(['estado' => $estado]);
        $turno->refresh()->loadCount('bloquesHorario');

        $despues = $this->mapTurno($turno);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'TURNO',
            $turno->id,
            'Estado del turno actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapTurno($turno);
    }

    public function listarBloques(): array
    {
        return BloqueHorario::query()
            ->with([
                'turno',
            ])
            ->withCount([
                'asignacionesAcademicas as asignaciones_activas_count' => fn ($query) => $query->where('estado', 'ACTIVO'),
            ])
            ->orderBy('turno_id')
            ->orderBy('hora_inicio')
            ->orderBy('nombre')
            ->get()
            ->map(fn (BloqueHorario $bloque) => $this->mapBloque($bloque))
            ->all();
    }

    public function registrarBloque(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarBloque($data);

        $bloque = BloqueHorario::query()->create([
            'turno_id' => (int) $data['turno_id'],
            'nombre' => trim($data['nombre']),
            'hora_inicio' => $data['hora_inicio'],
            'hora_fin' => $data['hora_fin'],
            'estado' => $data['estado'] ?? 'ACTIVO',
        ]);

        $bloque->load('turno');

        $despues = $this->mapBloque($bloque);
        $despues['accion_logica'] = 'CREAR_BLOQUE_HORARIO';

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'BLOQUE_HORARIO',
            $bloque->id,
            'Bloque horario registrado correctamente.',
            null,
            $despues,
            $ipOrigen
        );

        return $this->mapBloque($bloque);
    }

    public function actualizarBloque(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $bloque = $this->buscarBloque($id);
        $this->validarBloque($data, $bloque);
        $this->validarCambiosBloqueConAsignaciones($bloque, $data);
        $antes = $this->mapBloque($bloque);

        $bloque->update([
            'turno_id' => $data['turno_id'] ?? $bloque->turno_id,
            'nombre' => array_key_exists('nombre', $data) ? trim($data['nombre']) : $bloque->nombre,
            'hora_inicio' => $data['hora_inicio'] ?? $bloque->hora_inicio,
            'hora_fin' => $data['hora_fin'] ?? $bloque->hora_fin,
        ]);

        $bloque->refresh()->load('turno');

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'BLOQUE_HORARIO',
            $bloque->id,
            'Bloque horario actualizado correctamente.',
            $antes,
            $this->mapBloque($bloque),
            $ipOrigen
        );

        return $this->mapBloque($bloque);
    }

    public function cambiarEstadoBloque(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de bloque horario no valido.', 422);
        }

        $bloque = $this->buscarBloque($id);
        $this->validarCambioEstadoBloque($bloque, $estado);
        $antes = $this->mapBloque($bloque);

        $bloque->update(['estado' => $estado]);
        $bloque->refresh()->load('turno');

        $despues = $this->mapBloque($bloque);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'BLOQUE_HORARIO',
            $bloque->id,
            'Estado del bloque horario actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapBloque($bloque);
    }

    public function consultarDisponibilidad(): array
    {
        $aulas = $this->listarAulas();
        $turnos = $this->listarTurnos();
        $bloques = $this->listarBloques();

        $bloquesPorTurno = [];

        foreach ($bloques as $bloque) {
            $turnoNombre = $bloque['turno']['nombre'] ?? 'SIN_TURNO';
            $bloquesPorTurno[$turnoNombre][] = $bloque;
        }

        return [
            'resumen' => [
                'aulas_activas' => count(array_filter($aulas, fn ($aula) => $aula['estado'] === 'ACTIVO')),
                'turnos_activos' => count(array_filter($turnos, fn ($turno) => $turno['estado'] === 'ACTIVO')),
                'bloques_activos' => count(array_filter($bloques, fn ($bloque) => $bloque['estado'] === 'ACTIVO')),
                'asignaciones_activas' => AsignacionAcademica::query()->where('estado', 'ACTIVO')->count(),
            ],
            'gestiones_vigentes' => Gestion::query()
                ->where('estado', '!=', 'CERRADA')
                ->orderByDesc('fecha_inicio')
                ->get(['id', 'codigo', 'nombre', 'estado'])
                ->toArray(),
            'aulas_activas' => array_values(array_filter($aulas, fn ($aula) => $aula['estado'] === 'ACTIVO')),
            'turnos' => $turnos,
            'bloques_por_turno' => $bloquesPorTurno,
        ];
    }

    public function validarAula(array $data, ?Aula $aula = null): void
    {
        if (array_key_exists('codigo', $data)) {
            $codigo = trim($data['codigo']);
            $query = Aula::query()->whereRaw('UPPER(codigo) = ?', [mb_strtoupper($codigo)]);

            if ($aula) {
                $query->where('id', '!=', $aula->id);
            }

            if ($query->exists()) {
                throw new RuntimeException('Ya existe un aula con el mismo codigo.', 422);
            }
        }

        if (array_key_exists('capacidad', $data) && (int) $data['capacidad'] <= 0) {
            throw new RuntimeException('La capacidad del aula debe ser mayor a 0.', 422);
        }
    }

    public function validarTurno(array $data): void
    {
        $nombre = mb_strtoupper(trim($data['nombre']));

        if (! in_array($nombre, ['MANANA', 'TARDE', 'NOCHE'], true)) {
            throw new RuntimeException('El nombre del turno no es valido.', 422);
        }

        if (Turno::query()->whereRaw('UPPER(nombre) = ?', [$nombre])->exists()) {
            throw new RuntimeException('Ya existe un turno con el mismo nombre.', 422);
        }
    }

    public function validarBloque(array $data, ?BloqueHorario $bloque = null): void
    {
        $turnoId = (int) ($data['turno_id'] ?? $bloque?->turno_id ?? 0);
        $turno = Turno::query()->find($turnoId);

        if (! $turno) {
            throw new RuntimeException('El turno seleccionado no existe.', 422);
        }

        if ($turno->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden usar turnos activos para registrar bloques horarios.', 422);
        }

        $nombre = array_key_exists('nombre', $data) ? trim($data['nombre']) : $bloque?->nombre;
        $horaInicio = $data['hora_inicio'] ?? $bloque?->hora_inicio;
        $horaFin = $data['hora_fin'] ?? $bloque?->hora_fin;

        if ($horaInicio >= $horaFin) {
            throw new RuntimeException('La hora de inicio debe ser menor que la hora de fin.', 422);
        }

        $estado = $data['estado'] ?? $bloque?->estado ?? 'ACTIVO';

        $query = BloqueHorario::query()
            ->where('turno_id', $turnoId)
            ->whereRaw('UPPER(nombre) = ?', [mb_strtoupper($nombre)]);

        if ($bloque) {
            $query->where('id', '!=', $bloque->id);
        }

        if ($query->exists()) {
            throw new RuntimeException('Ya existe un bloque horario con el mismo nombre en el turno seleccionado.', 422);
        }

        if ($estado !== 'ACTIVO') {
            return;
        }

        // No basta con validar el nombre; los horarios no deben cruzarse dentro del turno.
        $conflictoHorario = BloqueHorario::query()
            ->where('turno_id', $turnoId)
            ->where('estado', 'ACTIVO')
            ->where('hora_inicio', '<', $horaFin)
            ->where('hora_fin', '>', $horaInicio);

        if ($bloque) {
            $conflictoHorario->where('id', '!=', $bloque->id);
        }

        if ($conflictoHorario->exists()) {
            throw new RuntimeException('Ya existe un bloque horario activo que se cruza con ese horario en el mismo turno.', 422);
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

    private function buscarAula(int $id): Aula
    {
        $aula = Aula::query()
            ->withCount([
                'asignacionesAcademicas as asignaciones_activas_count' => fn ($query) => $query->where('estado', 'ACTIVO'),
            ])
            ->find($id);

        if (! $aula) {
            throw new RuntimeException('Aula no encontrada.', 404);
        }

        return $aula;
    }

    private function buscarTurno(int $id): Turno
    {
        $turno = Turno::query()
            ->withCount('bloquesHorario')
            ->find($id);

        if (! $turno) {
            throw new RuntimeException('Turno no encontrado.', 404);
        }

        return $turno;
    }

    private function buscarBloque(int $id): BloqueHorario
    {
        $bloque = BloqueHorario::query()
            ->with('turno')
            ->withCount([
                'asignacionesAcademicas as asignaciones_activas_count' => fn ($query) => $query->where('estado', 'ACTIVO'),
            ])
            ->find($id);

        if (! $bloque) {
            throw new RuntimeException('Bloque horario no encontrado.', 404);
        }

        return $bloque;
    }

    private function validarCambioEstadoAula(Aula $aula, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        if (AsignacionAcademica::query()
            ->where('aula_id', $aula->id)
            ->where('estado', 'ACTIVO')
            ->exists()) {
            throw new RuntimeException('No se puede inactivar el aula porque tiene asignaciones academicas activas.', 422);
        }
    }

    private function validarCambioEstadoTurno(Turno $turno, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        if (BloqueHorario::query()
            ->where('turno_id', $turno->id)
            ->where('estado', 'ACTIVO')
            ->exists()) {
            throw new RuntimeException('No se puede inactivar el turno porque todavia tiene bloques horarios activos.', 422);
        }
    }

    private function validarCambioEstadoBloque(BloqueHorario $bloque, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        if (AsignacionAcademica::query()
            ->where('bloque_horario_id', $bloque->id)
            ->where('estado', 'ACTIVO')
            ->exists()) {
            throw new RuntimeException('No se puede inactivar el bloque horario porque tiene asignaciones academicas activas.', 422);
        }
    }

    private function validarCambiosBloqueConAsignaciones(BloqueHorario $bloque, array $data): void
    {
        if (($bloque->asignaciones_activas_count ?? 0) === 0) {
            return;
        }

        $turnoIdNuevo = (int) ($data['turno_id'] ?? $bloque->turno_id);
        $horaInicioNueva = (string) ($data['hora_inicio'] ?? $bloque->hora_inicio);
        $horaFinNueva = (string) ($data['hora_fin'] ?? $bloque->hora_fin);

        if (
            $turnoIdNuevo !== (int) $bloque->turno_id ||
            $horaInicioNueva !== (string) $bloque->hora_inicio ||
            $horaFinNueva !== (string) $bloque->hora_fin
        ) {
            throw new RuntimeException('No se puede modificar el horario del bloque porque tiene asignaciones académicas activas.', 422);
        }
    }

    private function mapAula(Aula $aula): array
    {
        return [
            'id' => $aula->id,
            'codigo' => $aula->codigo,
            'capacidad' => $aula->capacidad,
            'piso' => $aula->piso,
            'estado' => $aula->estado,
            'asignaciones_activas' => $aula->asignaciones_activas_count ?? 0,
            'creado_en' => optional($aula->creado_en)->toISOString(),
            'actualizado_en' => optional($aula->actualizado_en)->toISOString(),
        ];
    }

    private function mapTurno(Turno $turno): array
    {
        return [
            'id' => $turno->id,
            'nombre' => $turno->nombre,
            'estado' => $turno->estado,
            'cantidad_bloques' => $turno->bloques_horario_count ?? 0,
        ];
    }

    private function mapBloque(BloqueHorario $bloque): array
    {
        return [
            'id' => $bloque->id,
            'turno_id' => $bloque->turno_id,
            'nombre' => $bloque->nombre,
            'hora_inicio' => substr((string) $bloque->hora_inicio, 0, 5),
            'hora_fin' => substr((string) $bloque->hora_fin, 0, 5),
            'estado' => $bloque->estado,
            'asignaciones_activas' => $bloque->asignaciones_activas_count ?? 0,
            'turno' => $bloque->turno ? [
                'id' => $bloque->turno->id,
                'nombre' => $bloque->turno->nombre,
                'estado' => $bloque->turno->estado,
            ] : null,
        ];
    }
}
