<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU16_PublicarResultados\Services;

use App\Models\Gestion;
use App\Models\ResultadoAdmision;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class PublicacionService
{
    // CU16 publica los resultados generados en CU15.
    public function listarGestiones(): array
    {
        return Gestion::query()
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(function (Gestion $gestion) {
                $resultados = ResultadoAdmision::query()->where('gestion_id', $gestion->id);

                return [
                    'id' => $gestion->id,
                    'codigo' => $gestion->codigo,
                    'nombre' => $gestion->nombre,
                    'estado' => $gestion->estado,
                    'resultados_generados' => $resultados->count(),
                    'publicado' => $resultados->where('publicado', true)->exists(),
                ];
            })
            ->all();
    }

    public function obtenerDetallePublicacion(int $gestionId): array
    {
        $gestion = $this->validarGestion($gestionId);
        $resultados = $this->consultarResultadosPublicacion($gestion);
        $totalPostulantes = (int) $gestion->postulantes()->count();
        $publicados = collect($resultados)->where('publicado', true);

        return [
            'gestion' => $this->mapGestion($gestion),
            'validacion' => [
                'total_postulantes' => $totalPostulantes,
                'total_resultados' => count($resultados),
                'resultados_generados' => count($resultados) > 0,
                'resultados_completos' => $totalPostulantes > 0 && count($resultados) >= $totalPostulantes,
                'ya_publicada' => $publicados->isNotEmpty(),
                'publicado_en' => $publicados->max('publicado_en'),
            ],
            'resumen' => $this->armarResumenPublicacion($resultados),
            'resultados' => $resultados,
        ];
    }

    public function publicarResultados(int $gestionId, int $actorId, ?string $ipOrigen = null): array
    {
        $gestion = $this->validarGestion($gestionId);
        $this->validarResultadosGenerados($gestion);
        $this->validarResultadosCompletos($gestion);
        $this->validarNoPublicada($gestion);

        $this->ejecutarProcedurePublicacion($gestion, $actorId);

        return $this->obtenerDetallePublicacion($gestion->id);
    }

    public function validarGestion(int $gestionId): Gestion
    {
        $gestion = Gestion::query()->find($gestionId);

        if (! $gestion) {
            throw new RuntimeException('Gestion no encontrada.', 404);
        }

        return $gestion;
    }

    public function validarResultadosGenerados(Gestion $gestion): void
    {
        $total = ResultadoAdmision::query()
            ->where('gestion_id', $gestion->id)
            ->count();

        if ($total === 0) {
            throw new RuntimeException('No se puede publicar porque CU15 aun no genero resultados de admision.', 422);
        }
    }

    public function validarResultadosCompletos(Gestion $gestion): void
    {
        $totalPostulantes = (int) $gestion->postulantes()->count();
        $totalResultados = ResultadoAdmision::query()
            ->where('gestion_id', $gestion->id)
            ->count();

        if ($totalPostulantes === 0) {
            throw new RuntimeException('No se puede publicar porque la gestion no tiene postulantes registrados.', 422);
        }

        if ($totalResultados < $totalPostulantes) {
            throw new RuntimeException('No se puede publicar porque existen postulantes sin resultado de admision.', 422);
        }
    }

    public function validarNoPublicada(Gestion $gestion): void
    {
        $publicado = ResultadoAdmision::query()
            ->where('gestion_id', $gestion->id)
            ->where('publicado', true)
            ->exists();

        if ($publicado) {
            throw new RuntimeException('La gestion ya tiene resultados publicados.', 422);
        }
    }

    public function ejecutarProcedurePublicacion(Gestion $gestion, int $actorId): void
    {
        try {
            DB::statement('CALL sp_publicar_resultados_gestion(?, ?)', [$gestion->id, $actorId]);
        } catch (Throwable $exception) {
            throw new RuntimeException('No se pudo publicar los resultados: '.$exception->getMessage(), 422);
        }
    }

    public function consultarResultadosPublicacion(Gestion $gestion): array
    {
        return ResultadoAdmision::query()
            ->with(['postulante.persona', 'carreraAdmitida'])
            ->where('gestion_id', $gestion->id)
            ->orderBy('publicado')
            ->orderByDesc('puntaje_admision')
            ->orderBy('postulante_id')
            ->get()
            ->map(function (ResultadoAdmision $resultado) {
                $persona = $resultado->postulante?->persona;

                return [
                    'id' => $resultado->id,
                    'codigo_registro' => $resultado->postulante?->codigo_registro,
                    'postulante' => trim(implode(' ', array_filter([
                        $persona?->nombres,
                        $persona?->apellido_paterno,
                        $persona?->apellido_materno,
                    ]))),
                    'ci' => $persona?->ci,
                    'estado_admision' => $resultado->estado,
                    'carrera_admitida' => $resultado->carreraAdmitida?->nombre,
                    'opcion_admision' => $resultado->opcion_admision,
                    'puntaje_admision' => (float) ($resultado->puntaje_admision ?? 0),
                    'orden_merito' => $resultado->orden_merito,
                    'publicado' => (bool) $resultado->publicado,
                    'publicado_en' => optional($resultado->publicado_en)->toISOString(),
                    'observacion' => $resultado->observacion,
                ];
            })
            ->all();
    }

    public function registrarBitacora(
        ?int $actorId,
        string $accion,
        int $gestionId,
        string $descripcion,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            $accion,
            'RESULTADO_ADMISION',
            $gestionId,
            'ADMISION',
            $descripcion,
            null,
            $datosDespues,
            $ipOrigen
        );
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

    private function armarResumenPublicacion(array $resultados): array
    {
        $coleccion = collect($resultados);
        $publicados = $coleccion->where('publicado', true);

        return [
            'total_publicados' => $publicados->count(),
            'admitidos_primera' => $coleccion->where('estado_admision', 'ADMITIDO_PRIMERA_OPCION')->count(),
            'admitidos_segunda' => $coleccion->where('estado_admision', 'ADMITIDO_SEGUNDA_OPCION')->count(),
            'aprobados_sin_cupo' => $coleccion->where('estado_admision', 'APROBADO_SIN_CUPO')->count(),
            'no_admitidos' => $coleccion->where('estado_admision', 'NO_ADMITIDO_REPROBACION')->count(),
            'no_habilitados' => $coleccion->where('estado_admision', 'NO_HABILITADO')->count(),
            'publicado_en' => $publicados->max('publicado_en'),
        ];
    }
}
