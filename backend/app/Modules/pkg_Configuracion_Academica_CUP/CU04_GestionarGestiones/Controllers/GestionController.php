<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Requests\StoreGestionRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Requests\UpdateGestionRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Services\GestionService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class GestionController extends Controller
{
    public function __construct(private readonly GestionService $gestionService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->gestionService->listarGestiones(),
            'Listado de gestiones obtenido correctamente.'
        ));
    }

    public function store(StoreGestionRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->gestionService->crearGestion(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Gestión creada correctamente.',
            201
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->gestionService->obtenerDetalleGestion($id),
            'Detalle de gestión obtenido correctamente.'
        ));
    }

    public function update(UpdateGestionRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->gestionService->actualizarGestion(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Gestión actualizada correctamente.'
        ));
    }

    public function activar(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->gestionService->activarGestion(
                $id,
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Gestión activada correctamente.'
        ));
    }

    public function cerrar(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->gestionService->cerrarGestion(
                $id,
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Gestión cerrada correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar gestiones CUP.', 403);
        }
    }
}
