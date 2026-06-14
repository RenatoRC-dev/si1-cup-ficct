<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU20_ConsultarHistorialGestiones\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Reportes_Historial_CUP\CU20_ConsultarHistorialGestiones\Requests\HistorialRequest;
use App\Modules\pkg_Reportes_Historial_CUP\CU20_ConsultarHistorialGestiones\Services\HistorialGestionService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use Throwable;

class HistorialGestionController extends Controller
{
    public function __construct(private readonly HistorialGestionService $historialGestionService)
    {
    }

    public function index(Request $request)
    {
        return $this->execute($request, fn () => ApiResponse::success(
            $this->historialGestionService->listarGestiones($request->attributes->get('cup_roles', [])),
            'Listado historico de gestiones obtenido correctamente.'
        ));
    }

    public function show(Request $request, int $gestionId)
    {
        return $this->execute($request, fn () => ApiResponse::success(
            $this->historialGestionService->obtenerDetalleGestion(
                $gestionId,
                $request->attributes->get('cup_roles', []),
                $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Detalle historico de la gestion obtenido correctamente.'
        ));
    }

    public function comparar(HistorialRequest $request)
    {
        return $this->execute($request, fn () => ApiResponse::success(
            $this->historialGestionService->compararGestiones(
                $request->validated(),
                $request->attributes->get('cup_roles', []),
                $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Comparativo historico generado correctamente.'
        ));
    }

    private function execute(Request $request, callable $callback)
    {
        try {
            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }
}
