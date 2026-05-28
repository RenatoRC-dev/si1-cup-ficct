<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Requests\ChangePasswordRequest;
use App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Requests\LoginRequest;
use App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Requests\RecoverPasswordRequest;
use App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Services\AuthService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function login(LoginRequest $request)
    {
        try {
            $data = $this->authService->login($request->validated(), $request->ip());

            return ApiResponse::success($data, 'Inicio de sesion realizado correctamente.');
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    public function recuperarPassword(RecoverPasswordRequest $request)
    {
        try {
            $data = $this->authService->recuperarPassword($request->validated()['correo'], $request->ip());

            return ApiResponse::success($data, 'Se genero una contraseña temporal.');
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    public function obtenerPerfil(Request $request)
    {
        try {
            $data = $this->authService->obtenerPerfil($request);

            return ApiResponse::success($data, 'Perfil obtenido correctamente.');
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    public function cambiarPassword(ChangePasswordRequest $request)
    {
        try {
            $data = $this->authService->cambiarPassword($request, $request->validated());

            return ApiResponse::success($data, 'Contraseña actualizada correctamente.');
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }
}
