<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU12_ConsultarBitacora\Services;

use App\Models\Bitacora;
use RuntimeException;

class BitacoraService
{
    public function index(array $filtros = []): array
    {
        return $this->filtrar($filtros);
    }

    public function filtrar(array $filtros): array
    {
        $this->validarFiltros($filtros);

        return Bitacora::query()
            ->with(['usuario.persona'])
            ->when(! empty($filtros['fecha_inicio']), fn ($query) => $query->whereDate('creado_en', '>=', $filtros['fecha_inicio']))
            ->when(! empty($filtros['fecha_fin']), fn ($query) => $query->whereDate('creado_en', '<=', $filtros['fecha_fin']))
            ->when(! empty($filtros['usuario_id']), fn ($query) => $query->where('usuario_id', $filtros['usuario_id']))
            ->when(! empty($filtros['accion']), fn ($query) => $query->where('accion', $filtros['accion']))
            ->when(! empty($filtros['modulo']), fn ($query) => $query->where('modulo', 'ILIKE', '%'.$filtros['modulo'].'%'))
            ->when(! empty($filtros['tabla_afectada']), fn ($query) => $query->where('tabla_afectada', 'ILIKE', '%'.$filtros['tabla_afectada'].'%'))
            ->orderByDesc('creado_en')
            ->get()
            ->map(fn (Bitacora $bitacora) => $this->mapBitacora($bitacora))
            ->all();
    }

    public function show(int $id): array
    {
        $registro = $this->validarRegistro($id);

        return $this->mapBitacora($registro);
    }

    public function validarFiltros(array $filtros): void
    {
        if (! empty($filtros['fecha_inicio']) && ! empty($filtros['fecha_fin']) && $filtros['fecha_inicio'] > $filtros['fecha_fin']) {
            throw new RuntimeException('La fecha de inicio no puede ser mayor a la fecha fin.', 422);
        }
    }

    public function validarRegistro(int $id): Bitacora
    {
        $registro = Bitacora::query()->with(['usuario.persona'])->find($id);

        if (! $registro) {
            throw new RuntimeException('Registro de bitacora no encontrado.', 404);
        }

        return $registro;
    }

    public function consultarResponsable(Bitacora $bitacora): ?array
    {
        if (! $bitacora->usuario) {
            return null;
        }

        return [
            'id' => $bitacora->usuario->id,
            'username' => $bitacora->usuario->username,
            'persona' => $bitacora->usuario->persona ? [
                'id' => $bitacora->usuario->persona->id,
                'nombres' => $bitacora->usuario->persona->nombres,
                'apellido_paterno' => $bitacora->usuario->persona->apellido_paterno,
                'apellido_materno' => $bitacora->usuario->persona->apellido_materno,
                'correo' => $bitacora->usuario->persona->correo,
            ] : null,
        ];
    }

    private function mapBitacora(Bitacora $bitacora): array
    {
        $accionLogica = $bitacora->datos_despues['accion_logica'] ?? null;

        return [
            'id' => $bitacora->id,
            'accion' => $bitacora->accion,
            'accion_mostrada' => $accionLogica ?: $bitacora->accion,
            'tabla_afectada' => $bitacora->tabla_afectada,
            'registro_id' => $bitacora->registro_id,
            'modulo' => $bitacora->modulo,
            'descripcion' => $bitacora->descripcion,
            'datos_antes' => $bitacora->datos_antes,
            'datos_despues' => $bitacora->datos_despues,
            'ip_origen' => $bitacora->ip_origen,
            'creado_en' => $bitacora->creado_en,
            'responsable' => $this->consultarResponsable($bitacora),
        ];
    }
}
