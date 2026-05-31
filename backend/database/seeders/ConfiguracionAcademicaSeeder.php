<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConfiguracionAcademicaSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        /*
         * Gestiones base del CUP.
         * Dejamos una activa, una planificada y una cerrada para poder probar reglas del sistema.
         */
        $gestiones = [
            [
                'codigo' => 'CUP-1-2026',
                'nombre' => 'Curso Preuniversitario CUP 1-2026',
                'fecha_inicio' => '2026-02-03',
                'fecha_fin' => '2026-03-14',
                'capacidad_maxima_grupo' => 70,
                'nota_minima_aprobacion' => 60,
                'estado' => 'ACTIVA',
                'observacion' => 'Gestión activa para pruebas del ciclo 1.',
            ],
            [
                'codigo' => 'CUP-2-2026',
                'nombre' => 'Curso Preuniversitario CUP 2-2026',
                'fecha_inicio' => '2026-07-06',
                'fecha_fin' => '2026-08-15',
                'capacidad_maxima_grupo' => 70,
                'nota_minima_aprobacion' => 60,
                'estado' => 'PLANIFICADA',
                'observacion' => 'Gestión planificada para pruebas de configuración.',
            ],
            [
                'codigo' => 'CUP-2-2025',
                'nombre' => 'Curso Preuniversitario CUP 2-2025',
                'fecha_inicio' => '2025-07-07',
                'fecha_fin' => '2025-08-16',
                'capacidad_maxima_grupo' => 70,
                'nota_minima_aprobacion' => 60,
                'estado' => 'CERRADA',
                'observacion' => 'Gestión histórica para probar restricciones sobre datos cerrados.',
            ],
        ];

        foreach ($gestiones as $gestion) {
            DB::table('GESTION')->updateOrInsert(
                ['codigo' => $gestion['codigo']],
                [
                    'nombre' => $gestion['nombre'],
                    'fecha_inicio' => $gestion['fecha_inicio'],
                    'fecha_fin' => $gestion['fecha_fin'],
                    'capacidad_maxima_grupo' => $gestion['capacidad_maxima_grupo'],
                    'nota_minima_aprobacion' => $gestion['nota_minima_aprobacion'],
                    'estado' => $gestion['estado'],
                    'observacion' => $gestion['observacion'],
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );
        }

        /*
         * Carreras de la FICCT consideradas para el proceso CUP.
         */
        $carreras = [
            [
                'codigo' => 'SIS',
                'nombre' => 'Ingeniería en Sistemas',
            ],
            [
                'codigo' => 'INF',
                'nombre' => 'Ingeniería Informática',
            ],
            [
                'codigo' => 'RYT',
                'nombre' => 'Ingeniería en Redes y Telecomunicaciones',
            ],
            [
                'codigo' => 'ROB',
                'nombre' => 'Ingeniería en Robótica',
            ],
        ];

        foreach ($carreras as $carrera) {
            DB::table('CARRERA')->updateOrInsert(
                ['codigo' => $carrera['codigo']],
                [
                    'nombre' => $carrera['nombre'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );
        }

        $gestionesPorCodigo = DB::table('GESTION')->pluck('id', 'codigo');
        $carrerasPorCodigo = DB::table('CARRERA')->pluck('id', 'codigo');

        /*
         * Cupos por carrera y gestión.
         * Son datos suficientes para probar cupos, primera opción y segunda opción.
         */
        $cupos = [
            'CUP-1-2026' => [
                'SIS' => 120,
                'INF' => 100,
                'RYT' => 80,
                'ROB' => 60,
            ],
            'CUP-2-2026' => [
                'SIS' => 100,
                'INF' => 90,
                'RYT' => 70,
                'ROB' => 50,
            ],
            'CUP-2-2025' => [
                'SIS' => 110,
                'INF' => 90,
                'RYT' => 70,
                'ROB' => 40,
            ],
        ];

        foreach ($cupos as $codigoGestion => $cuposPorCarrera) {
            foreach ($cuposPorCarrera as $codigoCarrera => $cupo) {
                DB::table('GESTION_CARRERA_CUPO')->updateOrInsert(
                    [
                        'gestion_id' => $gestionesPorCodigo[$codigoGestion],
                        'carrera_id' => $carrerasPorCodigo[$codigoCarrera],
                    ],
                    [
                        'cupo' => $cupo,
                        'estado' => 'ACTIVO',
                        'creado_en' => $ahora,
                        'actualizado_en' => $ahora,
                    ]
                );
            }
        }

        /*
         * Materias base del CUP.
         */
        $materias = [
            [
                'codigo' => 'MAT',
                'nombre' => 'Matemáticas',
            ],
            [
                'codigo' => 'FIS',
                'nombre' => 'Física',
            ],
            [
                'codigo' => 'COM',
                'nombre' => 'Computación',
            ],
            [
                'codigo' => 'ING',
                'nombre' => 'Inglés',
            ],
        ];

        foreach ($materias as $materia) {
            DB::table('MATERIA')->updateOrInsert(
                ['codigo' => $materia['codigo']],
                [
                    'nombre' => $materia['nombre'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]
            );
        }

        $materiasPorCodigo = DB::table('MATERIA')->pluck('id', 'codigo');

        /*
         * Asociamos las materias a cada gestión.
         * Así el sistema ya puede formar grupos y asignaciones académicas.
         */
        foreach ($gestionesPorCodigo as $codigoGestion => $gestionId) {
            foreach ($materiasPorCodigo as $materiaId) {
                DB::table('GESTION_MATERIA')->updateOrInsert(
                    [
                        'gestion_id' => $gestionId,
                        'materia_id' => $materiaId,
                    ],
                    [
                        'estado' => 'ACTIVO',
                        'creado_en' => $ahora,
                    ]
                );
            }
        }

        /*
         * Catálogo para diferenciar procedencia urbana o provincial.
         * Esto sirve luego para reportes y KPIs por localidad.
         */
        $clasificaciones = [
            'CIUDAD',
            'PROVINCIA',
        ];

        foreach ($clasificaciones as $nombre) {
            DB::table('CLASIFICACION_LOCALIDAD')->updateOrInsert(
                ['nombre' => $nombre],
                [
                    'estado' => 'ACTIVO',
                ]
            );
        }

        $clasificacionesPorNombre = DB::table('CLASIFICACION_LOCALIDAD')->pluck('id', 'nombre');

        $ciudades = [
            [
                'nombre' => 'Santa Cruz de la Sierra',
                'clasificacion' => 'CIUDAD',
            ],
            [
                'nombre' => 'Montero',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Warnes',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'La Guardia',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Cotoca',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'El Torno',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Porongo',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Camiri',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Yapacaní',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'San Ignacio de Velasco',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Vallegrande',
                'clasificacion' => 'PROVINCIA',
            ],
            [
                'nombre' => 'Roboré',
                'clasificacion' => 'PROVINCIA',
            ],
        ];

        foreach ($ciudades as $ciudad) {
            DB::table('CIUDAD')->updateOrInsert(
                ['nombre' => $ciudad['nombre']],
                [
                    'clasificacion_localidad_id' => $clasificacionesPorNombre[$ciudad['clasificacion']],
                    'estado' => 'ACTIVO',
                ]
            );
        }

        /*
         * Requisitos por gestión.
         * Los obligatorios deben estar válidos antes de habilitar al postulante.
         */
        $requisitos = [
            [
                'nombre' => 'Fotocopia de carnet de identidad',
                'descripcion' => 'Documento de identidad vigente del postulante.',
                'obligatorio' => true,
            ],
            [
                'nombre' => 'Título de bachiller',
                'descripcion' => 'Documento que acredita la culminación del nivel secundario.',
                'obligatorio' => true,
            ],
            [
                'nombre' => 'Certificado de nacimiento',
                'descripcion' => 'Documento de respaldo para validación de datos personales.',
                'obligatorio' => true,
            ],
            [
                'nombre' => 'Comprobante de pago',
                'descripcion' => 'Respaldo del pago realizado mediante pasarela digital.',
                'obligatorio' => true,
            ],
            [
                'nombre' => 'Fotografía actualizada',
                'descripcion' => 'Fotografía del postulante para identificación interna.',
                'obligatorio' => false,
            ],
        ];

        foreach ($gestionesPorCodigo as $gestionId) {
            foreach ($requisitos as $requisito) {
                DB::table('REQUISITO')->updateOrInsert(
                    [
                        'gestion_id' => $gestionId,
                        'nombre' => $requisito['nombre'],
                    ],
                    [
                        'descripcion' => $requisito['descripcion'],
                        'obligatorio' => $requisito['obligatorio'],
                        'estado' => 'ACTIVO',
                        'creado_en' => $ahora,
                    ]
                );
            }
        }

        /*
         * Pasarelas de pago de prueba.
         * No representan pagos reales; solo permiten probar el flujo del sistema.
         */
        $pasarelas = [
            [
                'nombre' => 'Stripe CUP',
                'proveedor' => 'Stripe',
                'ambiente' => 'PRUEBA',
            ],
            [
                'nombre' => 'PayPal CUP',
                'proveedor' => 'PayPal',
                'ambiente' => 'PRUEBA',
            ],
            [
                'nombre' => 'PagosNet Bolivia',
                'proveedor' => 'PagosNet',
                'ambiente' => 'PRUEBA',
            ],
        ];

        foreach ($pasarelas as $pasarela) {
            DB::table('PASARELA_PAGO')->updateOrInsert(
                ['nombre' => $pasarela['nombre']],
                [
                    'proveedor' => $pasarela['proveedor'],
                    'ambiente' => $pasarela['ambiente'],
                    'estado' => 'ACTIVO',
                    'creado_en' => $ahora,
                ]
            );
        }
    }
}