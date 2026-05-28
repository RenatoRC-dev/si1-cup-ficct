<?php

namespace App\Console\Commands;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\UsuarioRol;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateCupAdmin extends Command
{
    protected $signature = 'cup:create-admin';

    protected $description = 'Crea los roles base y un administrador inicial para pruebas.';

    public function handle(): int
    {
        $this->info('Preparando roles base del sistema CUP...');

        $roles = [
            'ADMINISTRADOR_ACADEMICO' => 'Administrador Academico CUP',
            'DOCENTE' => 'Docente del curso preuniversitario',
            'AUTORIDAD_ACADEMICA' => 'Autoridad academica con acceso institucional',
        ];

        DB::transaction(function () use ($roles) {
            foreach ($roles as $nombre => $descripcion) {
                $rol = Rol::query()->firstOrCreate(
                    ['nombre' => $nombre],
                    [
                        'descripcion' => $descripcion,
                        'estado' => 'ACTIVO',
                        'creado_en' => now(),
                    ]
                );

                if ($rol->estado !== 'ACTIVO') {
                    $rol->update(['estado' => 'ACTIVO']);
                }
            }
        });

        $this->info('Roles verificados correctamente.');

        $adminRole = Rol::query()->where('nombre', 'ADMINISTRADOR_ACADEMICO')->firstOrFail();
        $adminCreated = false;

        DB::transaction(function () use ($adminRole, &$adminCreated) {
            $persona = Persona::query()->firstOrCreate(
                ['ci' => '0000001'],
                [
                    'nombres' => 'Administrador',
                    'apellido_paterno' => 'CUP',
                    'apellido_materno' => 'Sistema',
                    'correo' => 'admin@cup.test',
                    'sexo' => 'M',
                    'estado' => 'ACTIVO',
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]
            );

            $usuario = Usuario::query()->where('username', 'admin')->first();

            if (! $usuario) {
                $usuario = Usuario::query()->create([
                    'persona_id' => $persona->id,
                    'username' => 'admin',
                    'password_hash' => Hash::make('12345678'),
                    'estado' => 'ACTIVO',
                    'intentos_fallidos' => 0,
                    'max_intentos' => 3,
                    'debe_cambiar_password' => true,
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]);

                $adminCreated = true;
            }

            UsuarioRol::query()->where('usuario_id', $usuario->id)->update(['estado' => 'INACTIVO']);

            $usuarioRol = UsuarioRol::query()->firstOrNew([
                'usuario_id' => $usuario->id,
                'rol_id' => $adminRole->id,
            ]);

            $usuarioRol->estado = 'ACTIVO';
            $usuarioRol->creado_en = $usuarioRol->creado_en ?? now();
            $usuarioRol->save();
        });

        if ($adminCreated) {
            $this->info('Usuario administrador creado correctamente.');
            $this->line('Usuario: admin');
            $this->line('Password: 12345678');
        } else {
            $this->warn('El usuario administrador ya existia. Se verifico su rol activo.');
        }

        return self::SUCCESS;
    }
}
