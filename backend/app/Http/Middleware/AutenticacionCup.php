<?php

namespace App\Http\Middleware;

use App\Models\Usuario;
use App\Support\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AutenticacionCup
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return ApiResponse::error('Token de acceso no proporcionado.', null, 401);
        }

        $cacheKey = $this->buildCacheKey($token);
        $session = Cache::get($cacheKey);

        if (! $session) {
            return ApiResponse::error('Token de acceso invalido o expirado.', null, 401);
        }

        $usuario = Usuario::query()
            ->with(['persona', 'usuarioRoles.rol'])
            ->find($session['usuario_id'] ?? null);

        if (! $usuario || $usuario->estado !== 'ACTIVO') {
            Cache::forget($cacheKey);

            return ApiResponse::error('La sesion ya no es valida para este usuario.', null, 401);
        }

        $request->attributes->set('cup_token', $token);
        $request->attributes->set('cup_cache_key', $cacheKey);
        $request->attributes->set('cup_usuario_id', $usuario->id);
        $request->attributes->set('cup_roles', $session['roles'] ?? []);
        $request->attributes->set('cup_usuario', $usuario);

        return $next($request);
    }

    private function buildCacheKey(string $token): string
    {
        return 'cup_token:'.sha1($token);
    }
}
