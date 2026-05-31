<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Services;

use App\Models\Ciudad;
use App\Models\ClasificacionLocalidad;
use App\Support\Helpers\BitacoraHelper;
use RuntimeException;

class LocalidadService
{
    public function listarLocalidades(): array
    {
        return Ciudad::query()
            ->with(['clasificacionLocalidad'])
            ->withCount('postulantes')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Ciudad $localidad) => $this->mapLocalidad($localidad))
            ->all();
    }

    public function listarCatalogos(): array
    {
        return [
            'clasificaciones' => ClasificacionLocalidad::query()
                ->withCount('ciudades')
                ->orderBy('nombre')
                ->get()
                ->map(fn (ClasificacionLocalidad $clasificacion) => [
                    'id' => $clasificacion->id,
                    'nombre' => $clasificacion->nombre,
                    'estado' => $clasificacion->estado,
                    'cantidad_localidades' => $clasificacion->ciudades_count ?? 0,
                ])
                ->all(),
        ];
    }

    public function crearLocalidad(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $clasificacion = $this->validarClasificacion((int) $data['clasificacion_localidad_id']);
        $this->validarNombre($data['nombre']);

        $localidad = Ciudad::query()->create([
            'clasificacion_localidad_id' => $clasificacion->id,
            'nombre' => trim($data['nombre']),
            'estado' => $data['estado'] ?? 'ACTIVO',
        ]);

        $localidad->load('clasificacionLocalidad');

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            'CIUDAD',
            $localidad->id,
            'Localidad registrada correctamente.',
            null,
            $this->mapLocalidad($localidad),
            $ipOrigen
        );

        return $this->mapLocalidad($localidad);
    }

    public function actualizarLocalidad(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $localidad = $this->buscarLocalidad($id);
        $antes = $this->mapLocalidad($localidad);

        if (array_key_exists('clasificacion_localidad_id', $data)) {
            $this->validarClasificacion((int) $data['clasificacion_localidad_id']);
        }

        if (array_key_exists('nombre', $data)) {
            $this->validarNombre($data['nombre'], $localidad);
        }

        $localidad->update([
            'clasificacion_localidad_id' => $data['clasificacion_localidad_id'] ?? $localidad->clasificacion_localidad_id,
            'nombre' => array_key_exists('nombre', $data) ? trim($data['nombre']) : $localidad->nombre,
            'estado' => $data['estado'] ?? $localidad->estado,
        ]);

        $localidad->refresh()->load('clasificacionLocalidad');

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'CIUDAD',
            $localidad->id,
            'Localidad actualizada correctamente.',
            $antes,
            $this->mapLocalidad($localidad),
            $ipOrigen
        );

        return $this->mapLocalidad($localidad);
    }

    public function cambiarEstadoLocalidad(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw new RuntimeException('Estado de localidad no valido.', 422);
        }

        $localidad = $this->buscarLocalidad($id);
        $antes = $this->mapLocalidad($localidad);

        $localidad->update(['estado' => $estado]);
        $localidad->refresh()->load('clasificacionLocalidad');

        $despues = $this->mapLocalidad($localidad);
        $despues['accion_logica'] = 'CAMBIAR_ESTADO';

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            'CIUDAD',
            $localidad->id,
            'Estado de la localidad actualizado a '.$estado.'.',
            $antes,
            $despues,
            $ipOrigen
        );

        return $this->mapLocalidad($localidad);
    }

    private function buscarLocalidad(int $id): Ciudad
    {
        $localidad = Ciudad::query()
            ->with(['clasificacionLocalidad'])
            ->withCount('postulantes')
            ->find($id);

        if (! $localidad) {
            throw new RuntimeException('Localidad no encontrada.', 404);
        }

        return $localidad;
    }

    private function validarClasificacion(int $clasificacionId): ClasificacionLocalidad
    {
        $clasificacion = ClasificacionLocalidad::query()->find($clasificacionId);

        if (! $clasificacion) {
            throw new RuntimeException('La clasificacion seleccionada no existe.', 422);
        }

        if ($clasificacion->estado !== 'ACTIVO') {
            throw new RuntimeException('Solo se pueden usar clasificaciones activas.', 422);
        }

        return $clasificacion;
    }

    private function validarNombre(string $nombre, ?Ciudad $localidad = null): void
    {
        $query = Ciudad::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower(trim($nombre))]);

        if ($localidad) {
            $query->where('id', '!=', $localidad->id);
        }

        if ($query->exists()) {
            throw new RuntimeException('Ya existe una localidad con el mismo nombre.', 422);
        }
    }

    private function registrarBitacora(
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

    private function mapLocalidad(Ciudad $localidad): array
    {
        return [
            'id' => $localidad->id,
            'nombre' => $localidad->nombre,
            'estado' => $localidad->estado,
            'cantidad_postulantes' => $localidad->postulantes_count ?? 0,
            'clasificacion_localidad_id' => $localidad->clasificacion_localidad_id,
            'clasificacion_localidad' => $localidad->clasificacionLocalidad ? [
                'id' => $localidad->clasificacionLocalidad->id,
                'nombre' => $localidad->clasificacionLocalidad->nombre,
                'estado' => $localidad->clasificacionLocalidad->estado,
            ] : null,
        ];
    }
}
