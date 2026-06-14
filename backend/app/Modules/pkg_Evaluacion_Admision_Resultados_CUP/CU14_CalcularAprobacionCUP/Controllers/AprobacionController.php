<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU14_CalcularAprobacionCUP\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU14_CalcularAprobacionCUP\Requests\CalcularAprobacionRequest;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU14_CalcularAprobacionCUP\Services\AprobacionService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class AprobacionController extends Controller
{
    public function __construct(private readonly AprobacionService $aprobacionService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aprobacionService->listarGestiones(),
            'Listado de gestiones para aprobacion obtenido correctamente.'
        ));
    }

    public function show(Request $request, int $gestionId)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aprobacionService->obtenerDetalleAprobacion($gestionId),
            'Detalle de aprobacion obtenido correctamente.'
        ));
    }

    public function calcular(CalcularAprobacionRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aprobacionService->calcular(
                (int) $request->validated()['gestion_id'],
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Calculo de aprobacion ejecutado correctamente.'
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

    private function authorizeAdmin(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            throw new RuntimeException('No tiene permisos para calcular la aprobacion CUP.', 403);
        }
    }
}
