<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SeguridadSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();
        $password = Hash::make('12345678');

        /*
         * Roles principales del sistema CUP.
         * Se usan los mismos nombres permitidos por la base de datos.
         */
        $roles = [
            [
                'nombre' => 'ADMINISTRADOR_ACADEMICO',
                'descripcion' => 'Responsable de administrar el proceso académico y operativo del CUP.',
            ],
            [
                'nombre' => 'DOCENTE',
                'descripcion' => 'Docente asignado a materias y grupos del curso preuniversitario.',
            ],
            [
                'nombre' => 'AUTORIDAD_ACADEMICA',
                'descripcion' => 'Usuario de consulta y supervisión académica institucional.',
            ],
        ];

        foreach ($roles as $rol) {
            DB::table('ROL')->updateOrInsert(
                ['nombre' => $rol['nombre']],
                [
                    'descripcion' => $rol['descripcion'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                ]
            );
        }

        $rolesPorNombre = DB::table('ROL')->pluck('id', 'nombre');

        /*
         * Usuarios internos con datos realistas.
         * Todos usan la misma contraseña inicial para facilitar la prueba del sistema.
         */
        $usuarios = [
            [
                'ci' => '7801456',
                'nombres' => 'Marcelo Andrés',
                'apellido_paterno' => 'Rojas',
                'apellido_materno' => 'Vargas',
                'fecha_nacimiento' => '1987-04-12',
                'sexo' => 'M',
                'direccion' => 'Av. Busch, Santa Cruz de la Sierra',
                'telefono' => '70014561',
                'correo' => 'marcelo.rojas@cup.test',
                'username' => 'admin',
                'rol' => 'ADMINISTRADOR_ACADEMICO',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '6423189',
                'nombres' => 'Verónica Gabriela',
                'apellido_paterno' => 'Mendoza',
                'apellido_materno' => 'Salvatierra',
                'fecha_nacimiento' => '1982-08-19',
                'sexo' => 'F',
                'direccion' => 'Zona Equipetrol, Santa Cruz de la Sierra',
                'telefono' => '70024562',
                'correo' => 'veronica.mendoza@cup.test',
                'username' => 'autoridad.academica',
                'rol' => 'AUTORIDAD_ACADEMICA',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '7312458',
                'nombres' => 'Carlos Eduardo',
                'apellido_paterno' => 'Quiroga',
                'apellido_materno' => 'Paredes',
                'fecha_nacimiento' => '1985-02-27',
                'sexo' => 'M',
                'direccion' => 'Barrio Las Palmas, Santa Cruz',
                'telefono' => '70034563',
                'correo' => 'carlos.quiroga@cup.test',
                'username' => 'carlos.quiroga',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '6987451',
                'nombres' => 'María Fernanda',
                'apellido_paterno' => 'Suárez',
                'apellido_materno' => 'López',
                'fecha_nacimiento' => '1990-11-05',
                'sexo' => 'F',
                'direccion' => 'Av. Banzer, Santa Cruz',
                'telefono' => '70044564',
                'correo' => 'maria.suarez@cup.test',
                'username' => 'maria.suarez',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '8123490',
                'nombres' => 'Jorge Luis',
                'apellido_paterno' => 'Vaca',
                'apellido_materno' => 'Morales',
                'fecha_nacimiento' => '1988-07-21',
                'sexo' => 'M',
                'direccion' => 'Plan 3000, Santa Cruz',
                'telefono' => '70054565',
                'correo' => 'jorge.vaca@cup.test',
                'username' => 'jorge.vaca',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '7598123',
                'nombres' => 'Andrea Paola',
                'apellido_paterno' => 'Camacho',
                'apellido_materno' => 'Rivero',
                'fecha_nacimiento' => '1991-03-14',
                'sexo' => 'F',
                'direccion' => 'Villa Primero de Mayo, Santa Cruz',
                'telefono' => '70064566',
                'correo' => 'andrea.camacho@cup.test',
                'username' => 'andrea.camacho',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '8345129',
                'nombres' => 'Luis Alberto',
                'apellido_paterno' => 'Ortiz',
                'apellido_materno' => 'Fernández',
                'fecha_nacimiento' => '1984-12-09',
                'sexo' => 'M',
                'direccion' => 'Barrio Hamacas, Santa Cruz',
                'telefono' => '70074567',
                'correo' => 'luis.ortiz@cup.test',
                'username' => 'luis.ortiz',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '7123984',
                'nombres' => 'Patricia Alejandra',
                'apellido_paterno' => 'Gutiérrez',
                'apellido_materno' => 'Peña',
                'fecha_nacimiento' => '1989-06-30',
                'sexo' => 'F',
                'direccion' => 'Av. Mutualista, Santa Cruz',
                'telefono' => '70084568',
                'correo' => 'patricia.gutierrez@cup.test',
                'username' => 'patricia.gutierrez',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '8012376',
                'nombres' => 'Rodrigo Sebastián',
                'apellido_paterno' => 'Aguilera',
                'apellido_materno' => 'Núñez',
                'fecha_nacimiento' => '1986-09-17',
                'sexo' => 'M',
                'direccion' => 'Av. Alemana, Santa Cruz',
                'telefono' => '70094569',
                'correo' => 'rodrigo.aguilera@cup.test',
                'username' => 'rodrigo.aguilera',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
            [
                'ci' => '7456901',
                'nombres' => 'Lucía Daniela',
                'apellido_paterno' => 'Arce',
                'apellido_materno' => 'Ribera',
                'fecha_nacimiento' => '1992-01-25',
                'sexo' => 'F',
                'direccion' => 'Zona Norte, Santa Cruz',
                'telefono' => '70104570',
                'correo' => 'lucia.arce@cup.test',
                'username' => 'lucia.arce',
                'rol' => 'DOCENTE',
                'debe_cambiar_password' => false,
            ],
        ];

        foreach ($usuarios as $item) {
            DB::table('PERSONA')->updateOrInsert(
                ['ci' => $item['ci']],
                [
                    'nombres' => $item['nombres'],
                    'apellido_paterno' => $item['apellido_paterno'],
                    'apellido_materno' => $item['apellido_materno'],
                    'fecha_nacimiento' => $item['fecha_nacimiento'],
                    'sexo' => $item['sexo'],
                    'direccion' => $item['direccion'],
                    'telefono' => $item['telefono'],
                    'correo' => $item['correo'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );

            $persona = DB::table('PERSONA')
                ->where('ci', $item['ci'])
                ->first();

            DB::table('USUARIO')->updateOrInsert(
                ['username' => $item['username']],
                [
                    'persona_id' => $persona->id,
                    'password_hash' => $password,
                    'estado' => 'ACTIVO',
                    'intentos_fallidos' => 0,
                    'max_intentos' => 3,
                    'bloqueado_en' => null,
                    'debe_cambiar_password' => $item['debe_cambiar_password'],
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );

            $usuario = DB::table('USUARIO')
                ->where('username', $item['username'])
                ->first();

            DB::table('USUARIO_ROL')->updateOrInsert(
                [
                    'usuario_id' => $usuario->id,
                    'rol_id' => $rolesPorNombre[$item['rol']],
                ],
                [
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                ]
            );
        }
    }
}