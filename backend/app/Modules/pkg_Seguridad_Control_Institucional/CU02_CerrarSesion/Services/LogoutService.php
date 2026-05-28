<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU02_CerrarSesion\Services;

use App\Models\Usuario;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class LogoutService
{
    public function logout(Request $request): void
    {
        $usuario = $this->identificarUsuario($request);
        $this->invalidarSesion((string) $request->attributes->get('cup_cache_key'));
        $this->registrarCierreSesion($usuario, $request->ip());
    }

    public function identificarUsuario(Request $request): Usuario
    {
        $usuario = $request->attributes->get('cup_usuario');

        if (! $usuario instanceof Usuario) {
            throw new RuntimeException('No se pudo identificar al usuario autenticado.', 401);
        }

        return $usuario;
    }

    public function invalidarSesion(string $cacheKey): void
    {
        Cache::forget($cacheKey);
    }

    public function registrarCierreSesion(Usuario $usuario, ?string $ipOrigen = null): void
    {
        BitacoraHelper::registrar(
            $usuario->id,
            'LOGOUT',
            'USUARIO',
            $usuario->id,
            'SEGURIDAD',
            'Cierre de sesion del usuario.',
            null,
            null,
            $ipOrigen
        );
    }
}
