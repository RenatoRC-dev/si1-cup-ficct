<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Services;

use App\Models\Gestion;
use App\Models\GestionMateria;
use App\Models\Materia;
use App\Support\Helpers\BitacoraHelper;
use RuntimeException;

class MateriaService
{
    public function listarMaterias(): array
    {
        return Materia::query()
            ->with(['gestionMaterias.gestion'])
            ->withCount('gestionMaterias')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Materia $materia) => $this->mapMateria($materia))
            ->all();
    }

    public function crearMateria(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarMateria($data);

        $materia = Materia::query()->create([
            'codigo' => trim($data['codigo']),
            'nombre' => trim($data['nombre']),
            'estado' => $data['estado'] ?? 'ACTIVO',
        ]);

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'MATERIA',
            $materia->id,
            'Materia CUP creada.',
            null,
            $this->mapMateria($materia),
            $ipOrigen
        );

        return $this->mapMateria($materia);
    }

    public function actualizarMateria(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $materia = $this->buscarMateria($id);
        $this->validarMateria($data, $materia);
        $this->validarCambiosHistoricos($materia, $data);
        $antes = $this->mapMateria($materia);

        $materia->update([
            'codigo' => array_key_exists('codigo', $data) ? trim($data['codigo']) : $materia->codigo,
            'nombre' => array_key_exists('nombre', $data) ? trim($data['nombre']) : $materia->nombre,
        ]);

        $materia->refresh();

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'MATERIA',
            $materia->id,
            'Materia CUP actualizada.',
            $antes,
            $this->mapMateria($materia),
            $ipOrigen
        );

        return $this->mapMateria($materia);
    }

    public function obtenerDetalleMateria(int $id): array
    {
        return $this->mapMateria($this->buscarMateria($id));
    }

    public function cambiarEstadoMateria(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de materia no válido.', 422);
        }

        $materia = $this->buscarMateria($id);
        $this->validarCambioEstado($materia, $estado);
        $antes = $this->mapMateria($materia);

        $materia->update(['estado' => $estado]);
        $materia->refresh();

        $despues = $this->mapMateria($materia);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'MATERIA',
            $materia->id,
            'Estado de materia actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapMateria($materia);
    }

    public function asignarMateriaGestion(int $gestionId, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        [$gestion, $materia] = $this->validarAsignacionGestion($gestionId, $data);

        $gestionMateria = GestionMateria::query()->create([
            'gestion_id' => $gestion->id,
            'materia_id' => $materia->id,
            'estado' => 'ACTIVO',
        ]);

        $despues = [
            'gestion_id' => $gestion->id,
            'materia_id' => $materia->id,
            'accion_logica' => 'ASIGNAR_MATERIA_GESTION',
        ];

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'GESTION_MATERIA',
            $gestionMateria->id,
            'Materia asignada a la gestión seleccionada.',
            null,
            $despues,
            $ipOrigen
        );

        return $this->consultarMateriasGestion($gestionId);
    }

    public function consultarMateriasGestion(int $gestionId): array
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestión no encontrada.', 404);
        }

        $materias = GestionMateria::query()
            ->with('materia')
            ->where('gestion_id', $gestion->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (GestionMateria $item) => [
                'id' => $item->id,
                'gestion_id' => $item->gestion_id,
                'materia_id' => $item->materia_id,
                'estado' => $item->estado,
                'creado_en' => optional($item->creado_en)->toISOString(),
                'materia' => $item->materia ? [
                    'id' => $item->materia->id,
                    'codigo' => $item->materia->codigo,
                    'nombre' => $item->materia->nombre,
                    'estado' => $item->materia->estado,
                ] : null,
            ])
            ->all();

        return [
            'gestion' => [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
                'estado' => $gestion->estado,
            ],
            'materias' => $materias,
        ];
    }

    public function validarMateria(array $data, ?Materia $materia = null): void
    {
        $codigo = trim($data['codigo']);
        $nombre = trim($data['nombre']);

        $codigoQuery = Materia::query()->whereRaw('UPPER(codigo) = ?', [mb_strtoupper($codigo)]);
        $nombreQuery = Materia::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)]);

        if ($materia) {
            $codigoQuery->where('id', '!=', $materia->id);
            $nombreQuery->where('id', '!=', $materia->id);
        }

        if ($codigoQuery->exists()) {
            throw new RuntimeException('Ya existe una materia con el mismo código.', 422);
        }

        if ($nombreQuery->exists()) {
            throw new RuntimeException('Ya existe una materia con el mismo nombre.', 422);
        }
    }

    public function validarAsignacionGestion(int $gestionId, array $data): array
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestión no encontrada.', 404);
        }

        if ($gestion->estado === 'CERRADA') {
            throw new RuntimeException('No se pueden asignar materias a una gestión cerrada.', 422);
        }

        $materia = Materia::query()->find((int) ($data['materia_id'] ?? 0));

        if (! $materia) {
            throw new RuntimeException('Materia no encontrada.', 404);
        }

        if ($materia->estado !== 'ACTIVO') {
            throw new RuntimeException('La materia debe estar activa antes de asignarse a una gestión.', 422);
        }

        if (GestionMateria::query()->where('gestion_id', $gestionId)->where('materia_id', $materia->id)->exists()) {
            throw new RuntimeException('La materia ya fue asignada a esta gestión.', 422);
        }

        return [$gestion, $materia];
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
            'CONFIGURACION_ACADEMICA',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarMateria(int $id): Materia
    {
        $materia = Materia::query()->find($id);

        if (! $materia) {
            throw new RuntimeException('Materia no encontrada.', 404);
        }

        return $materia;
    }

    private function validarCambioEstado(Materia $materia, string $estado): void
    {
        if ($estado !== 'INACTIVO') {
            return;
        }

        $tieneAsignacionesVigentes = GestionMateria::query()
            ->where('materia_id', $materia->id)
            ->where('estado', 'ACTIVO')
            ->whereHas('gestion', fn ($query) => $query->where('estado', '!=', 'CERRADA'))
            ->exists();

        if ($tieneAsignacionesVigentes) {
            throw new RuntimeException('No se puede inactivar la materia porque está asignada a una gestión vigente.', 422);
        }
    }

    private function validarCambiosHistoricos(Materia $materia, array $data): void
    {
        $tieneHistorialCerrado = GestionMateria::query()
            ->where('materia_id', $materia->id)
            ->whereHas('gestion', fn ($query) => $query->where('estado', 'CERRADA'))
            ->exists();

        if (! $tieneHistorialCerrado) {
            return;
        }

        $codigoNuevo = array_key_exists('codigo', $data) ? trim($data['codigo']) : $materia->codigo;
        $nombreNuevo = array_key_exists('nombre', $data) ? trim($data['nombre']) : $materia->nombre;

        if ($codigoNuevo !== $materia->codigo || $nombreNuevo !== $materia->nombre) {
            throw new RuntimeException('No se puede modificar código o nombre porque la materia ya forma parte de una gestión cerrada.', 422);
        }
    }

    private function mapMateria(Materia $materia): array
    {
        $gestiones = $materia->relationLoaded('gestionMaterias')
            ? $materia->gestionMaterias
                ->filter(fn (GestionMateria $item) => $item->gestion)
                ->map(fn (GestionMateria $item) => [
                    'id' => $item->gestion->id,
                    'codigo' => $item->gestion->codigo,
                    'nombre' => $item->gestion->nombre,
                    'estado' => $item->gestion->estado,
                ])
                ->unique('id')
                ->values()
                ->all()
            : [];

        return [
            'id' => $materia->id,
            'codigo' => $materia->codigo,
            'nombre' => $materia->nombre,
            'estado' => $materia->estado,
            'cantidad_gestiones' => $materia->gestion_materias_count ?? null,
            'gestiones' => $gestiones,
            'creado_en' => optional($materia->creado_en)->toISOString(),
            'actualizado_en' => optional($materia->actualizado_en)->toISOString(),
        ];
    }
}
