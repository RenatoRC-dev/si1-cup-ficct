<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU15_GestionarAdmisionCupos\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU15_GestionarAdmisionCupos\Requests\AsignarAdmisionRequest;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU15_GestionarAdmisionCupos\Services\AdmisionService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class AdmisionController extends Controller
{
    public function __construct(private readonly AdmisionService $admisionService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdminOrAutoridad($request, fn () => ApiResponse::success(
            $this->admisionService->listarGestiones(),
            'Listado de gestiones para admision obtenido correctamente.'
        ));
    }

    public function show(Request $request, int $gestionId)
    {
        return $this->executeForAdminOrAutoridad($request, fn () => ApiResponse::success(
            $this->admisionService->obtenerDetalleAdmision($gestionId),
            'Detalle de admision obtenido correctamente.'
        ));
    }

    public function asignar(AsignarAdmisionRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->admisionService->asignarAdmision(
                (int) $request->validated()['gestion_id'],
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Admision por cupos ejecutada correctamente.'
        ));
    }

    public function resultados(Request $request, int $gestionId)
    {
        return $this->executeForAdminOrAutoridad($request, fn () => ApiResponse::success(
            $this->admisionService->obtenerResultadosAdmision($gestionId),
            'Resultados de admision obtenidos correctamente.'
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
            throw new RuntimeException('No tiene permisos para ejecutar la admision por cupos.', 403);
        }
    }

    private function authorizeAdminOrAutoridad(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (
            ! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)
            && ! in_array('AUTORIDAD_ACADEMICA', $roles, true)
        ) {
            throw new RuntimeException('No tiene permisos para consultar la admision por cupos.', 403);
        }
    }
}
