<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class RecursosOperacionSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();
        $password = Hash::make('12345678');

        $rolDocenteId = DB::table('ROL')->where('nombre', 'DOCENTE')->value('id');

        if (! $rolDocenteId) {
            throw new RuntimeException('Primero debe ejecutar SeguridadSeeder: no existe el rol DOCENTE.');
        }

        $gestionActivaId = DB::table('GESTION')->where('codigo', 'CUP-1-2026')->value('id');
        $gestionPlanificadaId = DB::table('GESTION')->where('codigo', 'CUP-2-2026')->value('id');

        if (! $gestionActivaId) {
            throw new RuntimeException('Primero debe ejecutar ConfiguracionAcademicaSeeder: no existe CUP-1-2026.');
        }

        $materiasPorCodigo = DB::table('MATERIA')->pluck('id', 'codigo');

        foreach (['MAT', 'FIS', 'COM', 'ING'] as $codigoMateria) {
            if (! isset($materiasPorCodigo[$codigoMateria])) {
                throw new RuntimeException("No existe la materia base {$codigoMateria}. Revise ConfiguracionAcademicaSeeder.");
            }
        }

        /*
         * Especialidades y cargos académicos.
         * Se cargan como catálogo base para el perfil académico del docente.
         */
        $especialidades = [
            [
                'nombre' => 'Matemática Aplicada',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Docencia en álgebra, funciones y razonamiento matemático para postulantes.',
            ],
            [
                'nombre' => 'Física General',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Docencia en mecánica básica, magnitudes y resolución de problemas físicos.',
            ],
            [
                'nombre' => 'Programación y Algoritmos',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Fundamentos de programación, lógica computacional y algoritmos básicos.',
            ],
            [
                'nombre' => 'Redes y Telecomunicaciones',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Conceptos iniciales de conectividad, redes y comunicación digital.',
            ],
            [
                'nombre' => 'Inglés Técnico',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Comprensión básica de textos técnicos y vocabulario académico en inglés.',
            ],
            [
                'nombre' => 'Robótica y Automatización',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Fundamentos de automatización, pensamiento lógico y sistemas embebidos.',
            ],
            [
                'nombre' => 'Bases de Datos',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Organización de información, consultas básicas y modelado inicial de datos.',
            ],
            [
                'nombre' => 'Sistemas de Información',
                'tipo' => 'ESPECIALIDAD',
                'descripcion' => 'Procesos, información institucional y apoyo académico mediante sistemas.',
            ],
            [
                'nombre' => 'Coordinador de Área CUP',
                'tipo' => 'CARGO',
                'descripcion' => 'Cargo académico para coordinación de materias o grupos del CUP.',
            ],
            [
                'nombre' => 'Docente Responsable de Grupo',
                'tipo' => 'CARGO',
                'descripcion' => 'Cargo operativo para seguimiento académico de un grupo asignado.',
            ],
        ];

        foreach ($especialidades as $especialidad) {
            DB::table('ESPECIALIDAD_CARGO')->updateOrInsert(
                [
                    'nombre' => $especialidad['nombre'],
                    'tipo' => $especialidad['tipo'],
                ],
                [
                    'descripcion' => $especialidad['descripcion'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                ]
            );
        }

        $especialidadesPorNombre = DB::table('ESPECIALIDAD_CARGO')
            ->where('tipo', 'ESPECIALIDAD')
            ->pluck('id', 'nombre');

        /*
         * Docentes con nombres reales y perfiles diferentes.
         * Algunos ya existen como usuarios por SeguridadSeeder; aquí se completa su rol académico como DOCENTE.
         */
        $docentes = [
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
                'codigo_docente' => 'DOC-001',
                'especialidades' => ['Matemática Aplicada'],
                'materias' => ['MAT'],
                'max_grupos' => 4,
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
                'codigo_docente' => 'DOC-002',
                'especialidades' => ['Inglés Técnico'],
                'materias' => ['ING'],
                'max_grupos' => 3,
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
                'codigo_docente' => 'DOC-003',
                'especialidades' => ['Programación y Algoritmos', 'Bases de Datos'],
                'materias' => ['COM'],
                'max_grupos' => 4,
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
                'codigo_docente' => 'DOC-004',
                'especialidades' => ['Física General'],
                'materias' => ['FIS'],
                'max_grupos' => 3,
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
                'codigo_docente' => 'DOC-005',
                'especialidades' => ['Redes y Telecomunicaciones', 'Sistemas de Información'],
                'materias' => ['COM'],
                'max_grupos' => 2,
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
                'codigo_docente' => 'DOC-006',
                'especialidades' => ['Matemática Aplicada', 'Física General'],
                'materias' => ['MAT', 'FIS'],
                'max_grupos' => 4,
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
                'codigo_docente' => 'DOC-007',
                'especialidades' => ['Robótica y Automatización', 'Programación y Algoritmos'],
                'materias' => ['COM', 'FIS'],
                'max_grupos' => 3,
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
                'codigo_docente' => 'DOC-008',
                'especialidades' => ['Inglés Técnico', 'Sistemas de Información'],
                'materias' => ['ING', 'COM'],
                'max_grupos' => 2,
            ],
            [
                'ci' => '8563214',
                'nombres' => 'Sofía Valeria',
                'apellido_paterno' => 'Justiniano',
                'apellido_materno' => 'Méndez',
                'fecha_nacimiento' => '1993-05-18',
                'sexo' => 'F',
                'direccion' => 'Doble vía La Guardia, Santa Cruz',
                'telefono' => '70114571',
                'correo' => 'sofia.justiniano@cup.test',
                'username' => 'sofia.justiniano',
                'codigo_docente' => 'DOC-009',
                'especialidades' => ['Matemática Aplicada', 'Sistemas de Información'],
                'materias' => ['MAT', 'COM'],
                'max_grupos' => 3,
            ],
            [
                'ci' => '8674325',
                'nombres' => 'Diego Armando',
                'apellido_paterno' => 'Salazar',
                'apellido_materno' => 'Molina',
                'fecha_nacimiento' => '1987-10-03',
                'sexo' => 'M',
                'direccion' => 'Zona Sur, Santa Cruz',
                'telefono' => '70124572',
                'correo' => 'diego.salazar@cup.test',
                'username' => 'diego.salazar',
                'codigo_docente' => 'DOC-010',
                'especialidades' => ['Física General', 'Robótica y Automatización'],
                'materias' => ['FIS'],
                'max_grupos' => 4,
            ],
            [
                'ci' => '8785436',
                'nombres' => 'Natalia Beatriz',
                'apellido_paterno' => 'Cuéllar',
                'apellido_materno' => 'Rojas',
                'fecha_nacimiento' => '1991-12-11',
                'sexo' => 'F',
                'direccion' => 'Barrio Sirari, Santa Cruz',
                'telefono' => '70134573',
                'correo' => 'natalia.cuellar@cup.test',
                'username' => 'natalia.cuellar',
                'codigo_docente' => 'DOC-011',
                'especialidades' => ['Bases de Datos', 'Programación y Algoritmos'],
                'materias' => ['COM'],
                'max_grupos' => 3,
            ],
            [
                'ci' => '8896547',
                'nombres' => 'José Manuel',
                'apellido_paterno' => 'Peralta',
                'apellido_materno' => 'Dávila',
                'fecha_nacimiento' => '1983-08-24',
                'sexo' => 'M',
                'direccion' => 'Av. Virgen de Cotoca, Santa Cruz',
                'telefono' => '70144574',
                'correo' => 'jose.peralta@cup.test',
                'username' => 'jose.peralta',
                'codigo_docente' => 'DOC-012',
                'especialidades' => ['Inglés Técnico'],
                'materias' => ['ING'],
                'max_grupos' => 2,
            ],
        ];

        foreach ($docentes as $item) {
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

            $persona = DB::table('PERSONA')->where('ci', $item['ci'])->first();

            DB::table('USUARIO')->updateOrInsert(
                ['username' => $item['username']],
                [
                    'persona_id' => $persona->id,
                    'password_hash' => $password,
                    'estado' => 'ACTIVO',
                    'intentos_fallidos' => 0,
                    'max_intentos' => 3,
                    'bloqueado_en' => null,
                    'debe_cambiar_password' => false,
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );

            $usuario = DB::table('USUARIO')->where('username', $item['username'])->first();

            DB::table('USUARIO_ROL')->updateOrInsert(
                [
                    'usuario_id' => $usuario->id,
                    'rol_id' => $rolDocenteId,
                ],
                [
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                ]
            );

            DB::table('DOCENTE')->updateOrInsert(
                ['persona_id' => $persona->id],
                [
                    'codigo_docente' => $item['codigo_docente'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );

            $docente = DB::table('DOCENTE')->where('persona_id', $persona->id)->first();

            foreach ($item['especialidades'] as $nombreEspecialidad) {
                DB::table('DOCENTE_ESPECIALIDAD')->updateOrInsert(
                    [
                        'docente_id' => $docente->id,
                        'especialidad_cargo_id' => $especialidadesPorNombre[$nombreEspecialidad],
                    ],
                    [
                        'creado_en' => $ahora,
                    ]
                );
            }

            foreach ($item['materias'] as $codigoMateria) {
                DB::table('DOCENTE_MATERIA')->updateOrInsert(
                    [
                        'docente_id' => $docente->id,
                        'materia_id' => $materiasPorCodigo[$codigoMateria],
                    ],
                    [
                        'creado_en' => $ahora,
                    ]
                );
            }

            DB::table('DOCENTE_GESTION')->updateOrInsert(
                [
                    'docente_id' => $docente->id,
                    'gestion_id' => $gestionActivaId,
                ],
                [
                    'estado_contratacion' => 'CONTRATADO',
                    'max_grupos_asignables' => $item['max_grupos'],
                    'fecha_contratacion' => '2026-01-20',
                    'observacion' => 'Contratación inicial para la gestión activa del CUP.',
                    'creado_en' => $ahora,
                ]
            );

            if ($gestionPlanificadaId && in_array($item['codigo_docente'], ['DOC-001', 'DOC-003', 'DOC-004', 'DOC-007', 'DOC-009'], true)) {
                DB::table('DOCENTE_GESTION')->updateOrInsert(
                    [
                        'docente_id' => $docente->id,
                        'gestion_id' => $gestionPlanificadaId,
                    ],
                    [
                        'estado_contratacion' => 'PENDIENTE',
                        'max_grupos_asignables' => 2,
                        'fecha_contratacion' => null,
                        'observacion' => 'Docente considerado para la próxima gestión CUP.',
                        'creado_en' => $ahora,
                    ]
                );
            }
        }

        /*
         * Aulas reales para operación inicial.
         * Se deja una mezcla de aulas normales, laboratorios y auditorio.
         */
        $aulas = [
            ['codigo' => 'A-101', 'capacidad' => 45, 'piso' => 'Primer piso', 'estado' => 'ACTIVO'],
            ['codigo' => 'A-102', 'capacidad' => 45, 'piso' => 'Primer piso', 'estado' => 'ACTIVO'],
            ['codigo' => 'A-103', 'capacidad' => 50, 'piso' => 'Primer piso', 'estado' => 'ACTIVO'],
            ['codigo' => 'A-201', 'capacidad' => 60, 'piso' => 'Segundo piso', 'estado' => 'ACTIVO'],
            ['codigo' => 'A-202', 'capacidad' => 60, 'piso' => 'Segundo piso', 'estado' => 'ACTIVO'],
            ['codigo' => 'LAB-1', 'capacidad' => 35, 'piso' => 'Bloque de laboratorios', 'estado' => 'ACTIVO'],
            ['codigo' => 'LAB-2', 'capacidad' => 35, 'piso' => 'Bloque de laboratorios', 'estado' => 'ACTIVO'],
            ['codigo' => 'LAB-ROB', 'capacidad' => 30, 'piso' => 'Laboratorio de robótica', 'estado' => 'ACTIVO'],
            ['codigo' => 'AUD-FICCT', 'capacidad' => 90, 'piso' => 'Planta baja', 'estado' => 'ACTIVO'],
            ['codigo' => 'A-301', 'capacidad' => 40, 'piso' => 'Tercer piso', 'estado' => 'INACTIVO'],
        ];

        foreach ($aulas as $aula) {
            DB::table('AULA')->updateOrInsert(
                ['codigo' => $aula['codigo']],
                [
                    'capacidad' => $aula['capacidad'],
                    'piso' => $aula['piso'],
                    'estado' => $aula['estado'],
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );
        }

        /*
         * Turnos oficiales. La base solo permite MANANA, TARDE y NOCHE.
         */
        foreach (['MANANA', 'TARDE', 'NOCHE'] as $turno) {
            DB::table('TURNO')->updateOrInsert(
                ['nombre' => $turno],
                [
                    'estado' => 'ACTIVO',
                ]
            );
        }

        $turnosPorNombre = DB::table('TURNO')->pluck('id', 'nombre');

        /*
         * Bloques horarios simples.
         * No representan días; el día se define después en la asignación académica.
         */
        $bloques = [
            ['turno' => 'MANANA', 'nombre' => 'M1 - 08:00 a 09:30', 'hora_inicio' => '08:00', 'hora_fin' => '09:30'],
            ['turno' => 'MANANA', 'nombre' => 'M2 - 09:45 a 11:15', 'hora_inicio' => '09:45', 'hora_fin' => '11:15'],
            ['turno' => 'MANANA', 'nombre' => 'M3 - 11:30 a 13:00', 'hora_inicio' => '11:30', 'hora_fin' => '13:00'],

            ['turno' => 'TARDE', 'nombre' => 'T1 - 14:00 a 15:30', 'hora_inicio' => '14:00', 'hora_fin' => '15:30'],
            ['turno' => 'TARDE', 'nombre' => 'T2 - 15:45 a 17:15', 'hora_inicio' => '15:45', 'hora_fin' => '17:15'],
            ['turno' => 'TARDE', 'nombre' => 'T3 - 17:30 a 19:00', 'hora_inicio' => '17:30', 'hora_fin' => '19:00'],

            ['turno' => 'NOCHE', 'nombre' => 'N1 - 19:00 a 20:15', 'hora_inicio' => '19:00', 'hora_fin' => '20:15'],
            ['turno' => 'NOCHE', 'nombre' => 'N2 - 20:20 a 21:35', 'hora_inicio' => '20:20', 'hora_fin' => '21:35'],
        ];

        foreach ($bloques as $bloque) {
            DB::table('BLOQUE_HORARIO')->updateOrInsert(
                [
                    'turno_id' => $turnosPorNombre[$bloque['turno']],
                    'nombre' => $bloque['nombre'],
                ],
                [
                    'hora_inicio' => $bloque['hora_inicio'],
                    'hora_fin' => $bloque['hora_fin'],
                    'estado' => 'ACTIVO',
                ]
            );
        }
    }
}