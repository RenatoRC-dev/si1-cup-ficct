<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Requests\StoreUsuarioRequest;
use App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Requests\UpdateUsuarioRequest;
use App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Services\UsuarioRolService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class UsuarioRolController extends Controller
{
    public function __construct(private readonly UsuarioRolService $usuarioRolService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->usuarioRolService->index(),
            'Listado de usuarios obtenido correctamente.'
        ));
    }

    public function store(StoreUsuarioRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->usuarioRolService->store(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Usuario creado correctamente.',
            201
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->usuarioRolService->show($id),
            'Usuario obtenido correctamente.'
        ));
    }

    public function update(UpdateUsuarioRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->usuarioRolService->update(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Usuario actualizado correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->usuarioRolService->cambiarEstado(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado del usuario actualizado correctamente.'
            );
        });
    }

    public function asignarRol(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'rol_id' => ['required', 'integer'],
            ]);

            return ApiResponse::success(
                $this->usuarioRolService->asignarRol(
                    $id,
                    (int) $payload['rol_id'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Rol del usuario actualizado correctamente.'
            );
        });
    }

    public function roles(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->usuarioRolService->listarRoles(),
            'Listado de roles obtenido correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar usuarios y roles.', 403);
        }
    }
}
