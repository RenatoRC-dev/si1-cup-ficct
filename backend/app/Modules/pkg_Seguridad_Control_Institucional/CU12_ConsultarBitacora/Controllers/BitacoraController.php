<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU12_ConsultarBitacora\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Seguridad_Control_Institucional\CU12_ConsultarBitacora\Requests\FiltroBitacoraRequest;
use App\Modules\pkg_Seguridad_Control_Institucional\CU12_ConsultarBitacora\Services\BitacoraService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class BitacoraController extends Controller
{
    public function __construct(private readonly BitacoraService $bitacoraService)
    {
    }

    public function index(FiltroBitacoraRequest $request)
    {
        return $this->executeReadOnly($request, fn () => ApiResponse::success(
            $this->bitacoraService->index($request->validated()),
            'Listado de bitacora obtenido correctamente.'
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeReadOnly($request, fn () => ApiResponse::success(
            $this->bitacoraService->show($id),
            'Detalle de bitacora obtenido correctamente.'
        ));
    }

    private function executeReadOnly(Request $request, callable $callback)
    {
        try {
            $this->authorizeConsulta($request);

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function authorizeConsulta(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (
            ! in_array('ADMINISTRADOR_ACADEMICO', $roles, true) &&
            ! in_array('AUTORIDAD_ACADEMICA', $roles, true)
        ) {
            throw new RuntimeException('No tiene permisos para consultar la bitacora.', 403);
        }
    }
}
