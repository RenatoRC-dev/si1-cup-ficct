<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Services;

use App\Models\Persona;
use App\Models\Usuario;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AuthService
{
    public function login(array $credentials, ?string $ipOrigen = null): array
    {
        $usuario = $this->validarCredenciales($credentials['identificador']);

        if (! $usuario) {
            throw new RuntimeException('Usuario no encontrado.', 404);
        }

        $this->validarEstadoUsuario($usuario);

        if (! Hash::check($credentials['password'], $usuario->password_hash)) {
            $this->registrarIntentoFallido($usuario, $ipOrigen);
            $this->bloquearSiCorresponde($usuario, $ipOrigen);

            throw new RuntimeException('Credenciales incorrectas.', 401);
        }

        $roles = $this->obtenerRolActivo($usuario);

        $usuario->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_en' => null,
            'ultimo_acceso' => now(),
        ])->save();

        $token = Str::random(80);
        $cacheKey = $this->buildCacheKey($token);

        Cache::put($cacheKey, [
            'usuario_id' => $usuario->id,
            'roles' => $roles->pluck('nombre')->values()->all(),
        ], now()->addMinutes(120));

        $usuario->load('persona');
        $this->registrarAcceso($usuario, $roles->pluck('nombre')->values()->all(), $ipOrigen);

        return [
            'token' => $token,
            ...$this->mapPerfil($usuario, $roles->map(fn ($rol) => [
                'id' => $rol->id,
                'nombre' => $rol->nombre,
                'descripcion' => $rol->descripcion,
            ])->values()->all()),
        ];
    }

    public function recuperarPassword(string $correo, ?string $ipOrigen = null): array
    {
        $persona = Persona::query()
            ->whereRaw('LOWER(correo) = ?', [mb_strtolower($correo)])
            ->first();

        if (! $persona) {
            throw new RuntimeException('No existe una persona registrada con ese correo.', 404);
        }

        $usuario = Usuario::query()
            ->with('persona')
            ->where('persona_id', $persona->id)
            ->first();

        if (! $usuario) {
            throw new RuntimeException('No existe un usuario interno asociado a ese correo.', 404);
        }

        if ($usuario->estado === 'INACTIVO') {
            throw new RuntimeException('El usuario asociado a ese correo se encuentra inactivo.', 403);
        }

        $passwordTemporal = $this->generarPasswordTemporal();
        $antes = [
            'estado' => $usuario->estado,
            'debe_cambiar_password' => $usuario->debe_cambiar_password,
            'intentos_fallidos' => $usuario->intentos_fallidos,
        ];

        $usuario->forceFill([
            'password_hash' => Hash::make($passwordTemporal),
            'debe_cambiar_password' => true,
            'intentos_fallidos' => 0,
            'bloqueado_en' => null,
            'estado' => $usuario->estado === 'BLOQUEADO' ? 'ACTIVO' : $usuario->estado,
        ])->save();

        // La tabla BITACORA no acepta RECUPERAR_PASSWORD como accion.
        BitacoraHelper::registrar(
            $usuario->id,
            'ACTUALIZAR',
            'USUARIO',
            $usuario->id,
            'SEGURIDAD',
            'Recuperacion de contraseña con generacion de password temporal.',
            $antes,
            [
                'accion_logica' => 'RECUPERAR_PASSWORD',
                'debe_cambiar_password' => true,
                'estado' => $usuario->estado,
            ],
            $ipOrigen
        );

        return [
            'correo' => $usuario->persona?->correo,
            'password_temporal' => App::environment('local') ? $passwordTemporal : null,
            'mensaje' => 'Ingrese con esta contraseña temporal y luego cambiela desde su perfil.',
        ];
    }

    public function generarPasswordTemporal(): string
    {
        return Str::upper(Str::random(4)).random_int(1000, 9999);
    }

    public function obtenerPerfil(Request $request): array
    {
        $usuario = $this->obtenerUsuarioAutenticado($request);
        $roles = $this->obtenerRolActivo($usuario)
            ->map(fn ($rol) => [
                'id' => $rol->id,
                'nombre' => $rol->nombre,
                'descripcion' => $rol->descripcion,
            ])->values()->all();

        return $this->mapPerfil($usuario, $roles);
    }

    public function cambiarPassword(Request $request, array $data): array
    {
        $usuario = $this->obtenerUsuarioAutenticado($request);

        if (! Hash::check($data['password_actual'], $usuario->password_hash)) {
            throw new RuntimeException('La contraseña actual no es correcta.', 422);
        }

        if ($data['password_actual'] === $data['password_nueva']) {
            throw new RuntimeException('La nueva contraseña debe ser diferente a la actual.', 422);
        }

        $antes = [
            'debe_cambiar_password' => $usuario->debe_cambiar_password,
        ];

        $usuario->forceFill([
            'password_hash' => Hash::make($data['password_nueva']),
            'debe_cambiar_password' => false,
        ])->save();

        // La tabla BITACORA no acepta CAMBIAR_PASSWORD como accion.
        BitacoraHelper::registrar(
            $usuario->id,
            'ACTUALIZAR',
            'USUARIO',
            $usuario->id,
            'SEGURIDAD',
            'Cambio de contraseña realizado desde el perfil.',
            $antes,
            [
                'accion_logica' => 'CAMBIAR_PASSWORD',
                'debe_cambiar_password' => false,
            ],
            $request->ip()
        );

        return $this->obtenerPerfil($request);
    }

    public function validarCredenciales(string $identificador): ?Usuario
    {
        return Usuario::query()
            ->with(['persona', 'usuarioRoles.rol'])
            ->whereRaw('LOWER(username) = ?', [mb_strtolower($identificador)])
            ->orWhereHas('persona', function ($query) use ($identificador) {
                $query->whereRaw('LOWER(correo) = ?', [mb_strtolower($identificador)]);
            })
            ->first();
    }

    public function validarEstadoUsuario(Usuario $usuario): void
    {
        if ($usuario->estado === 'INACTIVO') {
            throw new RuntimeException('El usuario se encuentra inactivo.', 403);
        }

        if ($usuario->estado === 'BLOQUEADO') {
            throw new RuntimeException('El usuario se encuentra bloqueado.', 403);
        }
    }

    public function obtenerRolActivo(Usuario $usuario)
    {
        $roles = $usuario->usuarioRoles()
            ->where('estado', 'ACTIVO')
            ->whereHas('rol', fn ($query) => $query->where('estado', 'ACTIVO'))
            ->with('rol')
            ->get()
            ->pluck('rol');

        if ($roles->isEmpty()) {
            throw new RuntimeException('El usuario no tiene roles activos asignados.', 403);
        }

        return $roles->values();
    }

    public function registrarAcceso(Usuario $usuario, array $roles, ?string $ipOrigen = null): void
    {
        BitacoraHelper::registrar(
            $usuario->id,
            'LOGIN',
            'USUARIO',
            $usuario->id,
            'SEGURIDAD',
            'Inicio de sesion correcto.',
            null,
            ['roles' => $roles],
            $ipOrigen
        );
    }

    public function registrarIntentoFallido(Usuario $usuario, ?string $ipOrigen = null): void
    {
        $antes = [
            'intentos_fallidos' => $usuario->intentos_fallidos,
            'estado' => $usuario->estado,
        ];

        $usuario->increment('intentos_fallidos');
        $usuario->refresh();

        BitacoraHelper::registrar(
            $usuario->id,
            'LOGIN',
            'USUARIO',
            $usuario->id,
            'SEGURIDAD',
            'Intento fallido de inicio de sesion.',
            $antes,
            [
                'intentos_fallidos' => $usuario->intentos_fallidos,
                'estado' => $usuario->estado,
            ],
            $ipOrigen
        );
    }

    public function bloquearSiCorresponde(Usuario $usuario, ?string $ipOrigen = null): void
    {
        if ($usuario->estado === 'BLOQUEADO') {
            BitacoraHelper::registrar(
                $usuario->id,
                'BLOQUEAR_USUARIO',
                'USUARIO',
                $usuario->id,
                'SEGURIDAD',
                'Usuario bloqueado por exceso de intentos fallidos.',
                null,
                ['bloqueado_en' => $usuario->bloqueado_en],
                $ipOrigen
            );
        }
    }

    private function buildCacheKey(string $token): string
    {
        return 'cup_token:'.sha1($token);
    }

    private function obtenerUsuarioAutenticado(Request $request): Usuario
    {
        $usuario = $request->attributes->get('cup_usuario');

        if (! $usuario instanceof Usuario) {
            throw new RuntimeException('No se pudo identificar al usuario autenticado.', 401);
        }

        $usuario->loadMissing(['persona', 'usuarioRoles.rol']);

        return $usuario;
    }

    private function mapPerfil(Usuario $usuario, array $roles): array
    {
        return [
            'usuario' => [
                'id' => $usuario->id,
                'username' => $usuario->username,
                'estado' => $usuario->estado,
                'ultimo_acceso' => $usuario->ultimo_acceso,
                'debe_cambiar_password' => $usuario->debe_cambiar_password,
            ],
            'persona' => $usuario->persona?->toArray(),
            'roles' => $roles,
        ];
    }
}
