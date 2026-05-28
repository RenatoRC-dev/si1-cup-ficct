<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Requests\GuardarCuposRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Requests\StoreCarreraRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Services\CarreraCupoService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class CarreraCupoController extends Controller
{
    public function __construct(private readonly CarreraCupoService $carreraCupoService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->carreraCupoService->listarCarreras(),
            'Listado de carreras obtenido correctamente.'
        ));
    }

    public function store(StoreCarreraRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->carreraCupoService->crearCarrera(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Carrera creada correctamente.',
            201
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->carreraCupoService->obtenerDetalleCarrera($id),
            'Detalle de carrera obtenido correctamente.'
        ));
    }

    public function update(StoreCarreraRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->carreraCupoService->actualizarCarrera(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Carrera actualizada correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->carreraCupoService->cambiarEstadoCarrera(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado de carrera actualizado correctamente.'
            );
        });
    }

    public function guardarCupos(GuardarCuposRequest $request, int $gestionId)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->carreraCupoService->guardarCuposGestion(
                $gestionId,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Cupos guardados correctamente.'
        ));
    }

    public function consultarCupos(Request $request, int $gestionId)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->carreraCupoService->consultarCuposGestion($gestionId),
            'Cupos de la gestión obtenidos correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar carreras y cupos.', 403);
        }
    }
}
