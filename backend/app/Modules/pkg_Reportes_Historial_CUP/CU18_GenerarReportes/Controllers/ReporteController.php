<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Requests\ExportarReporteRequest;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Requests\ReporteDinamicoRequest;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Requests\ReporteRequest;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ExportadorReporteService;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteAcademicoService;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteAdministrativoService;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteDashboardService;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteDinamicoService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use Throwable;

class ReporteController extends Controller
{
    public function __construct(
        private readonly ReporteDashboardService $reporteDashboardService,
        private readonly ReporteAcademicoService $reporteAcademicoService,
        private readonly ReporteAdministrativoService $reporteAdministrativoService,
        private readonly ReporteDinamicoService $reporteDinamicoService,
        private readonly ExportadorReporteService $exportadorReporteService
    ) {
    }

    public function dashboard(ReporteRequest $request)
    {
        return $this->execute($request, fn () => ApiResponse::success(
            $this->reporteDashboardService->obtenerDashboard(
                $request->validated(),
                $request->attributes->get('cup_roles', []),
                $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Dashboard de reportes obtenido correctamente.'
        ));
    }

    public function catalogos(ReporteRequest $request)
    {
        return $this->execute($request, fn () => ApiResponse::success(
            $this->reporteDashboardService->listarCatalogos(
                $request->validated(),
                $request->attributes->get('cup_roles', [])
            ),
            'Catalogos de reportes obtenidos correctamente.'
        ));
    }

    public function academico(ReporteRequest $request)
    {
        return $this->execute($request, function () use ($request) {
            $data = $this->reporteAcademicoService->generarReporte(
                (string) ($request->validated()['tipo_reporte'] ?? 'ranking_postulantes'),
                $request->validated()
            );

            $this->registrarBitacoraReporte(
                $request,
                'Reporte academico generado.',
                $data['gestion']['id'] ?? null,
                [
                    'tipo_reporte' => $data['tipo_reporte'] ?? null,
                ]
            );

            return ApiResponse::success($data, 'Reporte academico obtenido correctamente.');
        });
    }

    public function administrativo(ReporteRequest $request)
    {
        return $this->execute($request, function () use ($request) {
            $roles = $request->attributes->get('cup_roles', []);

            if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
                throw new \RuntimeException('No tiene permisos para consultar reportes operativos internos.', 403);
            }

            $data = $this->reporteAdministrativoService->generarReporte(
                (string) ($request->validated()['tipo_reporte'] ?? 'resumen_operativo'),
                $request->validated()
            );

            $this->registrarBitacoraReporte(
                $request,
                'Reporte administrativo generado.',
                $data['gestion']['id'] ?? null,
                [
                    'tipo_reporte' => $data['tipo_reporte'] ?? null,
                ]
            );

            return ApiResponse::success($data, 'Reporte administrativo obtenido correctamente.');
        });
    }

    public function dinamico(ReporteDinamicoRequest $request)
    {
        return $this->execute($request, function () use ($request) {
            $data = $this->reporteDinamicoService->consultar($request->validated());

            $this->registrarBitacoraReporte(
                $request,
                'Reporte dinamico escrito generado.',
                $request->validated()['gestion_id'] ?? null,
                [
                    'intencion' => $data['intencion'] ?? null,
                    'consulta' => $data['consulta_original'] ?? null,
                ]
            );

            return ApiResponse::success($data, 'Reporte dinamico generado correctamente.');
        });
    }

    public function exportar(ExportarReporteRequest $request)
    {
        try {
            return $this->exportadorReporteService->exportar(
                $request->validated(),
                $request->attributes->get('cup_roles', []),
                $request->attributes->get('cup_usuario_id'),
                $request->ip()
            );
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function execute(Request $request, callable $callback)
    {
        try {
            $this->reporteDashboardService->resolverRol($request->attributes->get('cup_roles', []));

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function registrarBitacoraReporte(
        Request $request,
        string $descripcion,
        ?int $gestionId = null,
        ?array $datosDespues = null
    ): void {
        $actorId = $request->attributes->get('cup_usuario_id');

        if (! $actorId) {
            return;
        }

        $this->reporteDashboardService->registrarBitacora(
            (int) $actorId,
            $descripcion,
            $gestionId,
            $datosDespues,
            $request->ip()
        );
    }
}
