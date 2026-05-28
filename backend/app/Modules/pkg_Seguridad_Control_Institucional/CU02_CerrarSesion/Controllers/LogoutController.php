<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU02_CerrarSesion\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Seguridad_Control_Institucional\CU02_CerrarSesion\Services\LogoutService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use Throwable;

class LogoutController extends Controller
{
    public function __construct(private readonly LogoutService $logoutService)
    {
    }

    public function logout(Request $request)
    {
        try {
            $this->logoutService->logout($request);

            return ApiResponse::success(null, 'Sesion cerrada correctamente.');
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }
}
