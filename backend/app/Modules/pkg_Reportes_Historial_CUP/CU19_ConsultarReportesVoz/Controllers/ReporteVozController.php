<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Requests\ReporteVozRequest;
use App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Services\ReporteVozService;
use App\Support\Responses\ApiResponse;
use Throwable;

class ReporteVozController extends Controller
{
    public function __construct(private readonly ReporteVozService $reporteVozService)
    {
    }

    public function consultar(ReporteVozRequest $request)
    {
        try {
            return ApiResponse::success(
                $this->reporteVozService->consultarPorVoz(
                    $request->validated(),
                    $request->attributes->get('cup_roles', []),
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Reporte por voz generado correctamente.'
            );
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }
}
