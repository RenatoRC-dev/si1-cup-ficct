<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Services;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\UsuarioRol;
use App\Support\Helpers\BitacoraHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UsuarioRolService
{
    public function index(): array
    {
        return Usuario::query()
            ->with(['persona', 'usuarioRoles.rol'])
            ->orderBy('id')
            ->get()
            ->map(fn (Usuario $usuario) => $this->mapUsuario($usuario))
            ->all();
    }

    public function show(int $id): array
    {
        return $this->mapUsuario($this->buscarUsuario($id));
    }

    public function store(array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarDatosUsuario($data, true);
        $rol = $this->validarRol((int) $data['rol_id']);

        $usuario = DB::transaction(function () use ($data, $rol) {
            $persona = Persona::query()->create([
                'ci' => $data['ci'],
                'nombres' => $data['nombres'],
                'apellido_paterno' => $data['apellido_paterno'],
                'apellido_materno' => $data['apellido_materno'],
                'fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
                'sexo' => $data['sexo'],
                'direccion' => $data['direccion'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'correo' => $data['correo'],
                'estado' => 'ACTIVO',
            ]);

            $usuario = Usuario::query()->create([
                'persona_id' => $persona->id,
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'estado' => $data['estado'] ?? 'ACTIVO',
                'intentos_fallidos' => 0,
                'max_intentos' => 3,
                'debe_cambiar_password' => $data['debe_cambiar_password'] ?? true,
            ]);

            UsuarioRol::query()->create([
                'usuario_id' => $usuario->id,
                'rol_id' => $rol->id,
                'estado' => 'ACTIVO',
                'creado_en' => now(),
            ]);

            return $usuario->load(['persona', 'usuarioRoles.rol']);
        });

        $this->registrarBitacora(
            $actorId,
            'CREAR',
            $usuario->id,
            'Usuario creado con su rol inicial.',
            null,
            $this->mapUsuario($usuario),
            $ipOrigen
        );

        return $this->mapUsuario($usuario);
    }

    public function update(int $id, array $data, int $actorId, ?string $ipOrigen = null): array
    {
        $this->validarDatosUsuario($data, false);
        $usuario = $this->buscarUsuario($id);
        $antes = $this->mapUsuario($usuario);

        DB::transaction(function () use ($usuario, $data) {
            $usuario->persona->update([
                'ci' => $data['ci'] ?? $usuario->persona->ci,
                'nombres' => $data['nombres'] ?? $usuario->persona->nombres,
                'apellido_paterno' => $data['apellido_paterno'] ?? $usuario->persona->apellido_paterno,
                'apellido_materno' => $data['apellido_materno'] ?? $usuario->persona->apellido_materno,
                'fecha_nacimiento' => array_key_exists('fecha_nacimiento', $data) ? $data['fecha_nacimiento'] : $usuario->persona->fecha_nacimiento,
                'sexo' => $data['sexo'] ?? $usuario->persona->sexo,
                'direccion' => array_key_exists('direccion', $data) ? $data['direccion'] : $usuario->persona->direccion,
                'telefono' => array_key_exists('telefono', $data) ? $data['telefono'] : $usuario->persona->telefono,
                'correo' => $data['correo'] ?? $usuario->persona->correo,
            ]);

            $payload = [
                'username' => $data['username'] ?? $usuario->username,
            ];

            if (array_key_exists('debe_cambiar_password', $data)) {
                $payload['debe_cambiar_password'] = $data['debe_cambiar_password'];
            }

            if (! empty($data['password'])) {
                $payload['password_hash'] = Hash::make($data['password']);
            }

            $usuario->update($payload);
        });

        $usuario->refresh()->load(['persona', 'usuarioRoles.rol']);

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            $usuario->id,
            'Datos del usuario actualizados.',
            $antes,
            $this->mapUsuario($usuario),
            $ipOrigen
        );

        return $this->mapUsuario($usuario);
    }

    public function cambiarEstado(int $id, string $estado, int $actorId, ?string $ipOrigen = null): array
    {
        if (! in_array($estado, ['ACTIVO', 'INACTIVO', 'BLOQUEADO'], true)) {
            throw new RuntimeException('Estado de usuario no valido.', 422);
        }

        $usuario = $this->buscarUsuario($id);
        $antes = $this->mapUsuario($usuario);

        $payload = ['estado' => $estado];

        if ($estado === 'ACTIVO') {
            $payload['intentos_fallidos'] = 0;
            $payload['bloqueado_en'] = null;
        }

        if ($estado === 'BLOQUEADO') {
            $payload['bloqueado_en'] = now();
        }

        $usuario->update($payload);
        $usuario->refresh()->load(['persona', 'usuarioRoles.rol']);

        $accion = $estado === 'BLOQUEADO' ? 'BLOQUEAR_USUARIO' : 'ACTUALIZAR';

        $this->registrarBitacora(
            $actorId,
            $accion,
            $usuario->id,
            'Estado del usuario actualizado a '.$estado.'.',
            $antes,
            $this->mapUsuario($usuario),
            $ipOrigen
        );

        return $this->mapUsuario($usuario);
    }

    public function asignarRol(int $id, int $rolId, int $actorId, ?string $ipOrigen = null): array
    {
        $usuario = $this->buscarUsuario($id);
        $rol = $this->validarRol($rolId);
        $antes = $this->mapUsuario($usuario);

        DB::transaction(function () use ($usuario, $rol) {
            UsuarioRol::query()
                ->where('usuario_id', $usuario->id)
                ->update(['estado' => 'INACTIVO']);

            $usuarioRol = UsuarioRol::query()->firstOrNew([
                'usuario_id' => $usuario->id,
                'rol_id' => $rol->id,
            ]);

            $usuarioRol->estado = 'ACTIVO';
            $usuarioRol->creado_en = $usuarioRol->creado_en ?? now();
            $usuarioRol->save();
        });

        $usuario->refresh()->load(['persona', 'usuarioRoles.rol']);

        $this->registrarBitacora(
            $actorId,
            'ACTUALIZAR',
            $usuario->id,
            'Rol activo del usuario actualizado.',
            $antes,
            $this->mapUsuario($usuario),
            $ipOrigen
        );

        return $this->mapUsuario($usuario);
    }

    public function listarRoles(): array
    {
        return Rol::query()
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'descripcion', 'estado'])
            ->toArray();
    }

    public function validarDatosUsuario(array $data, bool $creating = false): void
    {
        if ($creating && empty($data['password'])) {
            throw new RuntimeException('La password es obligatoria para crear el usuario.', 422);
        }
    }

    public function validarRol(int $rolId): Rol
    {
        $rol = Rol::query()->where('estado', 'ACTIVO')->find($rolId);

        if (! $rol) {
            throw new RuntimeException('El rol seleccionado no es valido o esta inactivo.', 422);
        }

        return $rol;
    }

    public function registrarBitacora(
        int $actorId,
        string $accion,
        int $registroId,
        string $descripcion,
        ?array $datosAntes = null,
        ?array $datosDespues = null,
        ?string $ipOrigen = null
    ): void {
        BitacoraHelper::registrar(
            $actorId,
            $accion,
            'USUARIO',
            $registroId,
            'SEGURIDAD',
            $descripcion,
            $datosAntes,
            $datosDespues,
            $ipOrigen
        );
    }

    private function buscarUsuario(int $id): Usuario
    {
        $usuario = Usuario::query()
            ->with(['persona', 'usuarioRoles.rol'])
            ->find($id);

        if (! $usuario) {
            throw new RuntimeException('Usuario no encontrado.', 404);
        }

        return $usuario;
    }

    private function mapUsuario(Usuario $usuario): array
    {
        return [
            'id' => $usuario->id,
            'username' => $usuario->username,
            'estado' => $usuario->estado,
            'intentos_fallidos' => $usuario->intentos_fallidos,
            'ultimo_acceso' => $usuario->ultimo_acceso,
            'debe_cambiar_password' => $usuario->debe_cambiar_password,
            'persona' => $usuario->persona ? [
                'id' => $usuario->persona->id,
                'ci' => $usuario->persona->ci,
                'nombres' => $usuario->persona->nombres,
                'apellido_paterno' => $usuario->persona->apellido_paterno,
                'apellido_materno' => $usuario->persona->apellido_materno,
                'fecha_nacimiento' => $usuario->persona->fecha_nacimiento,
                'sexo' => $usuario->persona->sexo,
                'direccion' => $usuario->persona->direccion,
                'telefono' => $usuario->persona->telefono,
                'correo' => $usuario->persona->correo,
                'estado' => $usuario->persona->estado,
            ] : null,
            'roles' => $usuario->usuarioRoles
                ->filter(fn ($usuarioRol) => $usuarioRol->estado === 'ACTIVO' && $usuarioRol->rol)
                ->map(fn ($usuarioRol) => [
                    'id' => $usuarioRol->rol->id,
                    'nombre' => $usuarioRol->rol->nombre,
                    'descripcion' => $usuarioRol->rol->descripcion,
                    'estado' => $usuarioRol->rol->estado,
                ])
                ->values()
                ->all(),
        ];
    }
}
