<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU16_PublicarResultados\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU16_PublicarResultados\Requests\PublicarResultadosRequest;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU16_PublicarResultados\Services\PublicacionService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class PublicacionController extends Controller
{
    public function __construct(private readonly PublicacionService $publicacionService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdminOrAutoridad($request, fn () => ApiResponse::success(
            $this->publicacionService->listarGestiones(),
            'Listado de gestiones para publicacion obtenido correctamente.'
        ));
    }

    public function show(Request $request, int $gestionId)
    {
        return $this->executeForAdminOrAutoridad($request, fn () => ApiResponse::success(
            $this->publicacionService->obtenerDetallePublicacion($gestionId),
            'Detalle de publicacion obtenido correctamente.'
        ));
    }

    public function publicar(PublicarResultadosRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->publicacionService->publicarResultados(
                (int) $request->validated()['gestion_id'],
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Resultados publicados correctamente.'
        ));
    }

    private function executeForAdmin(Request $request, callable $callback)
    {
        try {
            $this->authorizeAdmin($request);

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function executeForAdminOrAutoridad(Request $request, callable $callback)
    {
        try {
            $this->authorizeAdminOrAutoridad($request);

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function authorizeAdmin(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            throw new RuntimeException('No tiene permisos para publicar resultados.', 403);
        }
    }

    private function authorizeAdminOrAutoridad(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (
            ! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)
            && ! in_array('AUTORIDAD_ACADEMICA', $roles, true)
        ) {
            throw new RuntimeException('No tiene permisos para consultar la publicacion de resultados.', 403);
        }
    }
}
