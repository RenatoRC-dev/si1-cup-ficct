<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU17_ConsultarEstadoAdmision\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU17_ConsultarEstadoAdmision\Requests\ConsultaEstadoRequest;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU17_ConsultarEstadoAdmision\Services\ConsultaEstadoService;
use App\Support\Responses\ApiResponse;
use Throwable;

class ConsultaEstadoController extends Controller
{
    public function __construct(private readonly ConsultaEstadoService $consultaEstadoService)
    {
    }

    public function consultar(ConsultaEstadoRequest $request)
    {
        try {
            return ApiResponse::success(
                $this->consultaEstadoService->consultarEstado(
                    $request->validated(),
                    $request->ip()
                ),
                'Estado de admision consultado correctamente.'
            );
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }
}
