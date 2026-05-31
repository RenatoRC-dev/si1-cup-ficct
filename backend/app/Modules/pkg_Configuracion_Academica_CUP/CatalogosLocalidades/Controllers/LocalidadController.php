<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Requests\StoreLocalidadRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Requests\UpdateLocalidadRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Services\LocalidadService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class LocalidadController extends Controller
{
    public function __construct(private readonly LocalidadService $localidadService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->localidadService->listarLocalidades(),
            'Listado de localidades obtenido correctamente.'
        ));
    }

    public function catalogos(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->localidadService->listarCatalogos(),
            'Catalogos de localidades obtenidos correctamente.'
        ));
    }

    public function store(StoreLocalidadRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->localidadService->crearLocalidad(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Localidad registrada correctamente.',
            201
        ));
    }

    public function update(UpdateLocalidadRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->localidadService->actualizarLocalidad(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Localidad actualizada correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->localidadService->cambiarEstadoLocalidad(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado de la localidad actualizado correctamente.'
            );
        });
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
            throw new RuntimeException('No tiene permisos para gestionar localidades.', 403);
        }
    }
}
