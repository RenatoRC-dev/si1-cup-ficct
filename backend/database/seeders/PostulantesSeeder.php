<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostulantesSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = DB::table('USUARIO')->where('username', 'admin')->value('id');

        if (! $adminId) {
            throw new RuntimeException('Primero debe ejecutar SeguridadSeeder: no existe el usuario admin.');
        }

        $gestionId = DB::table('GESTION')->where('codigo', 'CUP-1-2026')->value('id');

        if (! $gestionId) {
            throw new RuntimeException('Primero debe ejecutar ConfiguracionAcademicaSeeder: no existe la gestion CUP-1-2026.');
        }

        $carreras = DB::table('CARRERA')->pluck('id', 'codigo');
        $ciudades = DB::table('CIUDAD')->pluck('id', 'nombre');
        $pasarelas = DB::table('PASARELA_PAGO')->where('estado', 'ACTIVO')->pluck('id', 'nombre');
        $requisitos = DB::table('REQUISITO')
            ->where('gestion_id', $gestionId)
            ->where('estado', 'ACTIVO')
            ->pluck('id', 'nombre');

        $this->validarCatalogos($carreras, $ciudades, $pasarelas, $requisitos);

        foreach ($this->postulantes() as $index => $item) {
            DB::transaction(function () use ($item, $index, $gestionId, $carreras, $ciudades, $pasarelas, $requisitos, $adminId) {
                $personaId = $this->guardarPersona($item);
                $postulanteId = $this->guardarPostulante($item, $gestionId, $personaId, $carreras, $ciudades);

                if ($item['estado'] === 'PENDIENTE') {
                    return;
                }

                $this->guardarRequisitos($postulanteId, $item, $requisitos, $adminId);

                if (in_array($item['estado'], ['HABILITADO', 'OBSERVADO', 'RECHAZADO'], true)) {
                    $this->guardarPago($postulanteId, $item, $index, $pasarelas, $adminId);
                }

                if ($item['estado'] === 'HABILITADO') {
                    $postulante = DB::table('POSTULANTE')->where('id', $postulanteId)->first();

                    if ($postulante->estado !== 'HABILITADO') {
                        DB::statement('CALL sp_habilitar_postulante(?, ?)', [
                            $postulanteId,
                            $adminId,
                        ]);
                    }

                    return;
                }

                DB::table('POSTULANTE')
                    ->where('id', $postulanteId)
                    ->update([
                        'estado' => $item['estado'],
                        'observacion' => $item['observacion'],
                        'actualizado_en' => now(),
                    ]);
            });
        }
    }

    private function validarCatalogos($carreras, $ciudades, $pasarelas, $requisitos): void
    {
        foreach (['SIS', 'INF', 'RYT', 'ROB'] as $codigo) {
            if (! isset($carreras[$codigo])) {
                throw new RuntimeException("No existe la carrera {$codigo}. Revise ConfiguracionAcademicaSeeder.");
            }
        }

        foreach (['Santa Cruz de la Sierra', 'Montero', 'Warnes', 'La Guardia'] as $ciudad) {
            if (! isset($ciudades[$ciudad])) {
                throw new RuntimeException("No existe la localidad {$ciudad}. Revise ConfiguracionAcademicaSeeder.");
            }
        }

        if ($pasarelas->isEmpty()) {
            throw new RuntimeException('No existen pasarelas de pago activas.');
        }

        foreach ([
            'Fotocopia de carnet de identidad',
            'Título de bachiller',
            'Certificado de nacimiento',
            'Comprobante de pago',
        ] as $requisito) {
            if (! isset($requisitos[$requisito])) {
                throw new RuntimeException("No existe el requisito obligatorio: {$requisito}.");
            }
        }
    }

    private function guardarPersona(array $item): int
    {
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
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]
        );

        return (int) DB::table('PERSONA')->where('ci', $item['ci'])->value('id');
    }

    private function guardarPostulante(array $item, int $gestionId, int $personaId, $carreras, $ciudades): int
    {
        $actual = DB::table('POSTULANTE')
            ->where('gestion_id', $gestionId)
            ->where('persona_id', $personaId)
            ->first();

        /*
         * Si ya fue habilitado antes, no lo bajamos de estado al repetir el seeder.
         */
        $estadoBase = $item['estado'] === 'HABILITADO'
            ? (($actual && $actual->estado === 'HABILITADO') ? 'HABILITADO' : 'PENDIENTE')
            : $item['estado'];

        DB::table('POSTULANTE')->updateOrInsert(
            [
                'gestion_id' => $gestionId,
                'persona_id' => $personaId,
            ],
            [
                'ciudad_id' => $ciudades[$item['ciudad']],
                'codigo_registro' => $item['codigo_registro'],
                'colegio_procedencia' => $item['colegio_procedencia'],
                'carrera_primera_id' => $carreras[$item['carrera_primera']],
                'carrera_segunda_id' => $item['carrera_segunda'] ? $carreras[$item['carrera_segunda']] : null,
                'estado' => $estadoBase,
                'observacion' => $item['observacion'],
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]
        );

        return (int) DB::table('POSTULANTE')
            ->where('gestion_id', $gestionId)
            ->where('persona_id', $personaId)
            ->value('id');
    }

    private function guardarRequisitos(int $postulanteId, array $item, $requisitos, int $adminId): void
    {
        foreach ($requisitos as $nombre => $requisitoId) {
            $estado = 'VALIDO';
            $observacion = 'Documento revisado y aceptado.';

            if ($item['estado'] === 'OBSERVADO' && $nombre === $item['requisito_observado']) {
                $estado = 'OBSERVADO';
                $observacion = $item['observacion'];
            }

            if ($item['estado'] === 'RECHAZADO' && $nombre === $item['requisito_observado']) {
                $estado = 'RECHAZADO';
                $observacion = $item['observacion'];
            }

            DB::table('POSTULANTE_REQUISITO')->updateOrInsert(
                [
                    'postulante_id' => $postulanteId,
                    'requisito_id' => $requisitoId,
                ],
                [
                    'estado' => $estado,
                    'observacion' => $observacion,
                    'validado_por_usuario_id' => $adminId,
                    'fecha_validacion' => now(),
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]
            );
        }
    }

    private function guardarPago(int $postulanteId, array $item, int $index, $pasarelas, int $adminId): void
    {
        $pasarelaIds = array_values($pasarelas->all());
        $pasarelaId = $pasarelaIds[$index % count($pasarelaIds)];

        $estadoPago = match ($item['estado']) {
            'HABILITADO' => 'CONFIRMADO',
            'OBSERVADO' => 'PENDIENTE',
            'RECHAZADO' => 'RECHAZADO',
            default => 'PENDIENTE',
        };

        $codigoTransaccion = match ($estadoPago) {
            'CONFIRMADO' => 'CUP-PAGO-' . str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
            'PENDIENTE' => 'CUP-PEND-' . str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
            'RECHAZADO' => 'CUP-RECH-' . str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
            default => null,
        };

        $fechaSolicitud = now()->subDays(20 - ($index % 10));
        $fechaConfirmacion = $estadoPago === 'CONFIRMADO'
            ? $fechaSolicitud->copy()->addHours(2)
            : null;

        DB::table('PAGO')->updateOrInsert(
            ['codigo_transaccion' => $codigoTransaccion],
            [
                'postulante_id' => $postulanteId,
                'pasarela_pago_id' => $pasarelaId,
                'monto' => 350.00,
                'moneda' => 'BOB',
                'referencia_externa' => 'REF-CUP-' . str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'url_comprobante' => 'https://comprobantes.cup.test/' . strtolower($codigoTransaccion),
                'estado' => $estadoPago,
                'fecha_solicitud' => $fechaSolicitud,
                'fecha_confirmacion' => $fechaConfirmacion,
                'confirmado_por_usuario_id' => $estadoPago === 'CONFIRMADO' ? $adminId : null,
                'observacion' => match ($estadoPago) {
                    'CONFIRMADO' => 'Pago confirmado mediante pasarela de prueba.',
                    'PENDIENTE' => 'Pago registrado pendiente de confirmacion administrativa.',
                    'RECHAZADO' => 'Pago rechazado por datos inconsistentes.',
                    default => null,
                },
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]
        );
    }

    private function postulantes(): array
    {
        return [
            [
                'ci' => '9501201',
                'nombres' => 'Ana Sofía',
                'apellido_paterno' => 'Vargas',
                'apellido_materno' => 'Méndez',
                'fecha_nacimiento' => '2007-02-12',
                'sexo' => 'F',
                'direccion' => 'Barrio Guabirá, Montero',
                'telefono' => '72100101',
                'correo' => 'ana.vargas@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Unidad Educativa Nacional Montero',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0001',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante con documentación completa.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501202',
                'nombres' => 'Miguel Ángel',
                'apellido_paterno' => 'Rivero',
                'apellido_materno' => 'Salvatierra',
                'fecha_nacimiento' => '2006-09-18',
                'sexo' => 'M',
                'direccion' => 'Zona Norte, Santa Cruz de la Sierra',
                'telefono' => '72100102',
                'correo' => 'miguel.rivero@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Colegio Don Bosco',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0002',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante habilitado para cursar el CUP.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501203',
                'nombres' => 'Camila Andrea',
                'apellido_paterno' => 'Cuéllar',
                'apellido_materno' => 'Roca',
                'fecha_nacimiento' => '2007-05-04',
                'sexo' => 'F',
                'direccion' => 'Zona central de Warnes',
                'telefono' => '72100103',
                'correo' => 'camila.cuellar@postulantes.cup.test',
                'ciudad' => 'Warnes',
                'colegio_procedencia' => 'Unidad Educativa Warnes',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0003',
                'estado' => 'HABILITADO',
                'observacion' => 'Documentos verificados sin observación.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501204',
                'nombres' => 'Diego Fernando',
                'apellido_paterno' => 'Paz',
                'apellido_materno' => 'Justiniano',
                'fecha_nacimiento' => '2006-11-22',
                'sexo' => 'M',
                'direccion' => 'Doble vía La Guardia',
                'telefono' => '72100104',
                'correo' => 'diego.paz@postulantes.cup.test',
                'ciudad' => 'La Guardia',
                'colegio_procedencia' => 'Unidad Educativa La Guardia',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0004',
                'estado' => 'HABILITADO',
                'observacion' => 'Pago y requisitos confirmados.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501205',
                'nombres' => 'Valeria Daniela',
                'apellido_paterno' => 'Moreno',
                'apellido_materno' => 'Gutiérrez',
                'fecha_nacimiento' => '2007-01-29',
                'sexo' => 'F',
                'direccion' => 'Zona Cotoca centro',
                'telefono' => '72100105',
                'correo' => 'valeria.moreno@postulantes.cup.test',
                'ciudad' => 'Cotoca',
                'colegio_procedencia' => 'Unidad Educativa Cotoca',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0005',
                'estado' => 'HABILITADO',
                'observacion' => 'Registro consolidado correctamente.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501206',
                'nombres' => 'José Ignacio',
                'apellido_paterno' => 'Peña',
                'apellido_materno' => 'Aguilera',
                'fecha_nacimiento' => '2006-07-15',
                'sexo' => 'M',
                'direccion' => 'Av. Beni, Santa Cruz de la Sierra',
                'telefono' => '72100106',
                'correo' => 'jose.pena@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Colegio La Salle',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'RYT',
                'codigo_registro' => 'CUP-2026-0006',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante habilitado con pago confirmado.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501207',
                'nombres' => 'Mariana Alejandra',
                'apellido_paterno' => 'Rojas',
                'apellido_materno' => 'Terán',
                'fecha_nacimiento' => '2007-03-11',
                'sexo' => 'F',
                'direccion' => 'Barrio Villa Verde, Montero',
                'telefono' => '72100107',
                'correo' => 'mariana.rojas@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Colegio San José de Montero',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0007',
                'estado' => 'HABILITADO',
                'observacion' => 'Expediente revisado y aceptado.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501208',
                'nombres' => 'Gabriel Alejandro',
                'apellido_paterno' => 'Suárez',
                'apellido_materno' => 'Molina',
                'fecha_nacimiento' => '2006-12-02',
                'sexo' => 'M',
                'direccion' => 'Zona central de El Torno',
                'telefono' => '72100108',
                'correo' => 'gabriel.suarez@postulantes.cup.test',
                'ciudad' => 'El Torno',
                'colegio_procedencia' => 'Unidad Educativa El Torno',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0008',
                'estado' => 'HABILITADO',
                'observacion' => 'Documentos y pago conformes.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501209',
                'nombres' => 'Fernanda Belén',
                'apellido_paterno' => 'Saavedra',
                'apellido_materno' => 'Ortiz',
                'fecha_nacimiento' => '2007-08-19',
                'sexo' => 'F',
                'direccion' => 'Porongo, zona municipal',
                'telefono' => '72100109',
                'correo' => 'fernanda.saavedra@postulantes.cup.test',
                'ciudad' => 'Porongo',
                'colegio_procedencia' => 'Unidad Educativa Porongo',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0009',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante lista para asignación a grupo.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501210',
                'nombres' => 'Luis Fernando',
                'apellido_paterno' => 'Arnez',
                'apellido_materno' => 'Vaca',
                'fecha_nacimiento' => '2006-04-28',
                'sexo' => 'M',
                'direccion' => 'Camiri, barrio Petrolero',
                'telefono' => '72100110',
                'correo' => 'luis.arnez@postulantes.cup.test',
                'ciudad' => 'Camiri',
                'colegio_procedencia' => 'Colegio Nacional Camiri',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0010',
                'estado' => 'HABILITADO',
                'observacion' => 'Requisitos obligatorios completos.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501211',
                'nombres' => 'Natalia Gabriela',
                'apellido_paterno' => 'Hurtado',
                'apellido_materno' => 'Ribera',
                'fecha_nacimiento' => '2007-06-17',
                'sexo' => 'F',
                'direccion' => 'Yapacaní, zona norte',
                'telefono' => '72100111',
                'correo' => 'natalia.hurtado@postulantes.cup.test',
                'ciudad' => 'Yapacaní',
                'colegio_procedencia' => 'Unidad Educativa Yapacaní',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'RYT',
                'codigo_registro' => 'CUP-2026-0011',
                'estado' => 'HABILITADO',
                'observacion' => 'Pago validado en pasarela.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501212',
                'nombres' => 'Sebastián Andrés',
                'apellido_paterno' => 'Mercado',
                'apellido_materno' => 'López',
                'fecha_nacimiento' => '2006-10-09',
                'sexo' => 'M',
                'direccion' => 'Barrio Equipetrol, Santa Cruz de la Sierra',
                'telefono' => '72100112',
                'correo' => 'sebastian.mercado@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Colegio Marista',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0012',
                'estado' => 'HABILITADO',
                'observacion' => 'Inscripción consolidada.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501213',
                'nombres' => 'Paula Ximena',
                'apellido_paterno' => 'Chávez',
                'apellido_materno' => 'Dávila',
                'fecha_nacimiento' => '2007-09-03',
                'sexo' => 'F',
                'direccion' => 'Warnes, barrio Satélite',
                'telefono' => '72100113',
                'correo' => 'paula.chavez@postulantes.cup.test',
                'ciudad' => 'Warnes',
                'colegio_procedencia' => 'Colegio Cristo Rey Warnes',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0013',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante habilitada correctamente.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501214',
                'nombres' => 'Rodrigo Martín',
                'apellido_paterno' => 'Serrano',
                'apellido_materno' => 'Flores',
                'fecha_nacimiento' => '2006-05-23',
                'sexo' => 'M',
                'direccion' => 'Montero, zona oeste',
                'telefono' => '72100114',
                'correo' => 'rodrigo.serrano@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Unidad Educativa Santa Ana',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0014',
                'estado' => 'HABILITADO',
                'observacion' => 'Registro listo para grupos.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501215',
                'nombres' => 'Adriana Isabel',
                'apellido_paterno' => 'Vargas',
                'apellido_materno' => 'Céspedes',
                'fecha_nacimiento' => '2007-12-13',
                'sexo' => 'F',
                'direccion' => 'Vallegrande, zona central',
                'telefono' => '72100115',
                'correo' => 'adriana.vargas@postulantes.cup.test',
                'ciudad' => 'Vallegrande',
                'colegio_procedencia' => 'Colegio Nacional Vallegrande',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0015',
                'estado' => 'HABILITADO',
                'observacion' => 'Documentación aceptada.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501216',
                'nombres' => 'Nicolás Esteban',
                'apellido_paterno' => 'Pereira',
                'apellido_materno' => 'Cortez',
                'fecha_nacimiento' => '2006-03-26',
                'sexo' => 'M',
                'direccion' => 'Roboré, barrio ferroviario',
                'telefono' => '72100116',
                'correo' => 'nicolas.pereira@postulantes.cup.test',
                'ciudad' => 'Roboré',
                'colegio_procedencia' => 'Unidad Educativa Roboré',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0016',
                'estado' => 'HABILITADO',
                'observacion' => 'Pago confirmado y requisitos válidos.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501217',
                'nombres' => 'Daniela Patricia',
                'apellido_paterno' => 'Justiniano',
                'apellido_materno' => 'Arce',
                'fecha_nacimiento' => '2007-07-07',
                'sexo' => 'F',
                'direccion' => 'Av. Alemana, Santa Cruz de la Sierra',
                'telefono' => '72100117',
                'correo' => 'daniela.justiniano@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Colegio Nacional Florida',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0017',
                'estado' => 'HABILITADO',
                'observacion' => 'Inscripción regularizada.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501218',
                'nombres' => 'Eduardo Javier',
                'apellido_paterno' => 'Limpias',
                'apellido_materno' => 'Quiroga',
                'fecha_nacimiento' => '2006-01-30',
                'sexo' => 'M',
                'direccion' => 'La Guardia, barrio El Carmen',
                'telefono' => '72100118',
                'correo' => 'eduardo.limpias@postulantes.cup.test',
                'ciudad' => 'La Guardia',
                'colegio_procedencia' => 'Unidad Educativa El Carmen',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'RYT',
                'codigo_registro' => 'CUP-2026-0018',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante con registro completo.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501219',
                'nombres' => 'Carla Vanessa',
                'apellido_paterno' => 'Montaño',
                'apellido_materno' => 'Rojas',
                'fecha_nacimiento' => '2007-04-06',
                'sexo' => 'F',
                'direccion' => 'Cotoca, barrio San Juan',
                'telefono' => '72100119',
                'correo' => 'carla.montano@postulantes.cup.test',
                'ciudad' => 'Cotoca',
                'colegio_procedencia' => 'Unidad Educativa San Juan',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0019',
                'estado' => 'HABILITADO',
                'observacion' => 'Habilitación realizada por cumplimiento total.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501220',
                'nombres' => 'Matías Alejandro',
                'apellido_paterno' => 'Salvatierra',
                'apellido_materno' => 'Peña',
                'fecha_nacimiento' => '2006-06-14',
                'sexo' => 'M',
                'direccion' => 'Montero, barrio Fabril',
                'telefono' => '72100120',
                'correo' => 'matias.salvatierra@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Unidad Educativa Guabirá',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0020',
                'estado' => 'HABILITADO',
                'observacion' => 'Postulante habilitado para cursar.',
                'requisito_observado' => null,
            ],

            [
                'ci' => '9501221',
                'nombres' => 'Lucía Fernanda',
                'apellido_paterno' => 'Arias',
                'apellido_materno' => 'Cabrera',
                'fecha_nacimiento' => '2007-10-21',
                'sexo' => 'F',
                'direccion' => 'Barrio Hamacas, Santa Cruz de la Sierra',
                'telefono' => '72100121',
                'correo' => 'lucia.arias@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Colegio Cardenal Cushing',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0021',
                'estado' => 'OBSERVADO',
                'observacion' => 'Debe presentar una fotocopia de carnet más legible.',
                'requisito_observado' => 'Fotocopia de carnet de identidad',
            ],
            [
                'ci' => '9501222',
                'nombres' => 'Juan Pablo',
                'apellido_paterno' => 'Méndez',
                'apellido_materno' => 'Rioja',
                'fecha_nacimiento' => '2006-08-02',
                'sexo' => 'M',
                'direccion' => 'Warnes, barrio El Progreso',
                'telefono' => '72100122',
                'correo' => 'juan.mendez@postulantes.cup.test',
                'ciudad' => 'Warnes',
                'colegio_procedencia' => 'Unidad Educativa El Progreso',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0022',
                'estado' => 'OBSERVADO',
                'observacion' => 'El título de bachiller debe ser actualizado o legalizado.',
                'requisito_observado' => 'Título de bachiller',
            ],
            [
                'ci' => '9501223',
                'nombres' => 'Renata Nicole',
                'apellido_paterno' => 'Franco',
                'apellido_materno' => 'Justiniano',
                'fecha_nacimiento' => '2007-11-12',
                'sexo' => 'F',
                'direccion' => 'Montero, barrio 24 de Septiembre',
                'telefono' => '72100123',
                'correo' => 'renata.franco@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Colegio María Auxiliadora',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'RYT',
                'codigo_registro' => 'CUP-2026-0023',
                'estado' => 'OBSERVADO',
                'observacion' => 'Certificado de nacimiento pendiente de verificación.',
                'requisito_observado' => 'Certificado de nacimiento',
            ],
            [
                'ci' => '9501224',
                'nombres' => 'Bruno Esteban',
                'apellido_paterno' => 'Roca',
                'apellido_materno' => 'Salazar',
                'fecha_nacimiento' => '2006-02-08',
                'sexo' => 'M',
                'direccion' => 'La Guardia, zona sur',
                'telefono' => '72100124',
                'correo' => 'bruno.roca@postulantes.cup.test',
                'ciudad' => 'La Guardia',
                'colegio_procedencia' => 'Unidad Educativa Héroes del Chaco',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => 'CUP-2026-0024',
                'estado' => 'OBSERVADO',
                'observacion' => 'Comprobante de pago pendiente de confirmación.',
                'requisito_observado' => 'Comprobante de pago',
            ],
            [
                'ci' => '9501225',
                'nombres' => 'Gabriela Alejandra',
                'apellido_paterno' => 'Molina',
                'apellido_materno' => 'Paz',
                'fecha_nacimiento' => '2007-01-19',
                'sexo' => 'F',
                'direccion' => 'El Torno, barrio Nuevo Amanecer',
                'telefono' => '72100125',
                'correo' => 'gabriela.molina@postulantes.cup.test',
                'ciudad' => 'El Torno',
                'colegio_procedencia' => 'Unidad Educativa Nuevo Amanecer',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0025',
                'estado' => 'OBSERVADO',
                'observacion' => 'La fotografía presentada no cumple el formato solicitado.',
                'requisito_observado' => 'Fotografía actualizada',
            ],
            [
                'ci' => '9501226',
                'nombres' => 'Marco Antonio',
                'apellido_paterno' => 'Sandoval',
                'apellido_materno' => 'Cuéllar',
                'fecha_nacimiento' => '2006-09-27',
                'sexo' => 'M',
                'direccion' => 'Yapacaní, barrio San Pedro',
                'telefono' => '72100126',
                'correo' => 'marco.sandoval@postulantes.cup.test',
                'ciudad' => 'Yapacaní',
                'colegio_procedencia' => 'Colegio San Pedro',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'RYT',
                'codigo_registro' => 'CUP-2026-0026',
                'estado' => 'OBSERVADO',
                'observacion' => 'Debe subsanar observación del comprobante presentado.',
                'requisito_observado' => 'Comprobante de pago',
            ],

            [
                'ci' => '9501227',
                'nombres' => 'Sofía Elena',
                'apellido_paterno' => 'Molina',
                'apellido_materno' => 'Vargas',
                'fecha_nacimiento' => '2007-03-08',
                'sexo' => 'F',
                'direccion' => 'Santa Cruz de la Sierra, zona Los Lotes',
                'telefono' => '72100127',
                'correo' => 'sofia.molina@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Unidad Educativa Fe y Alegría',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'INF',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Preinscripción registrada; falta presentar documentos físicos.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501228',
                'nombres' => 'Álvaro Daniel',
                'apellido_paterno' => 'Ibáñez',
                'apellido_materno' => 'Camacho',
                'fecha_nacimiento' => '2006-12-18',
                'sexo' => 'M',
                'direccion' => 'Montero, barrio Urkupiña',
                'telefono' => '72100128',
                'correo' => 'alvaro.ibanez@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Unidad Educativa Urkupiña',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Preinscripción web pendiente de revisión.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501229',
                'nombres' => 'Elena Paola',
                'apellido_paterno' => 'Morales',
                'apellido_materno' => 'Rivera',
                'fecha_nacimiento' => '2007-06-03',
                'sexo' => 'F',
                'direccion' => 'Warnes, zona industrial',
                'telefono' => '72100129',
                'correo' => 'elena.morales@postulantes.cup.test',
                'ciudad' => 'Warnes',
                'colegio_procedencia' => 'Unidad Educativa Andrés Ibáñez',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'INF',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Aún no presentó requisitos en físico.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501230',
                'nombres' => 'Kevin Mauricio',
                'apellido_paterno' => 'Ribera',
                'apellido_materno' => 'Flores',
                'fecha_nacimiento' => '2006-10-31',
                'sexo' => 'M',
                'direccion' => 'La Guardia, km 9',
                'telefono' => '72100130',
                'correo' => 'kevin.ribera@postulantes.cup.test',
                'ciudad' => 'La Guardia',
                'colegio_procedencia' => 'Colegio Técnico La Guardia',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Preinscripción pendiente de consolidación.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501231',
                'nombres' => 'Roxana Milenka',
                'apellido_paterno' => 'Céspedes',
                'apellido_materno' => 'López',
                'fecha_nacimiento' => '2007-02-24',
                'sexo' => 'F',
                'direccion' => 'Cotoca, barrio Santa María',
                'telefono' => '72100131',
                'correo' => 'roxana.cespedes@postulantes.cup.test',
                'ciudad' => 'Cotoca',
                'colegio_procedencia' => 'Unidad Educativa Santa María',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'RYT',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Registro inicial recibido por formulario público.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501232',
                'nombres' => 'Tomás Alejandro',
                'apellido_paterno' => 'Velasco',
                'apellido_materno' => 'Paredes',
                'fecha_nacimiento' => '2006-05-12',
                'sexo' => 'M',
                'direccion' => 'Santa Cruz de la Sierra, Villa Primero de Mayo',
                'telefono' => '72100132',
                'correo' => 'tomas.velasco@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Colegio San Agustín',
                'carrera_primera' => 'INF',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Debe acercarse a secretaría para revisión documental.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501233',
                'nombres' => 'Milena Camila',
                'apellido_paterno' => 'Ortiz',
                'apellido_materno' => 'Montaño',
                'fecha_nacimiento' => '2007-07-25',
                'sexo' => 'F',
                'direccion' => 'Montero, zona mercado central',
                'telefono' => '72100133',
                'correo' => 'milena.ortiz@postulantes.cup.test',
                'ciudad' => 'Montero',
                'colegio_procedencia' => 'Unidad Educativa Germán Busch',
                'carrera_primera' => 'ROB',
                'carrera_segunda' => 'SIS',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Preinscripción pendiente de pago y documentos.',
                'requisito_observado' => null,
            ],
            [
                'ci' => '9501234',
                'nombres' => 'Héctor Gabriel',
                'apellido_paterno' => 'Núñez',
                'apellido_materno' => 'Mercado',
                'fecha_nacimiento' => '2006-11-06',
                'sexo' => 'M',
                'direccion' => 'Porongo, zona Urubó',
                'telefono' => '72100134',
                'correo' => 'hector.nunez@postulantes.cup.test',
                'ciudad' => 'Porongo',
                'colegio_procedencia' => 'Unidad Educativa Urubó',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'INF',
                'codigo_registro' => null,
                'estado' => 'PENDIENTE',
                'observacion' => 'Preinscripción registrada correctamente.',
                'requisito_observado' => null,
            ],

            [
                'ci' => '9501235',
                'nombres' => 'Alejandra Nicole',
                'apellido_paterno' => 'Cortez',
                'apellido_materno' => 'Saavedra',
                'fecha_nacimiento' => '2007-04-22',
                'sexo' => 'F',
                'direccion' => 'Santa Cruz de la Sierra, Plan 3000',
                'telefono' => '72100135',
                'correo' => 'alejandra.cortez@postulantes.cup.test',
                'ciudad' => 'Santa Cruz de la Sierra',
                'colegio_procedencia' => 'Unidad Educativa Plan 3000',
                'carrera_primera' => 'SIS',
                'carrera_segunda' => 'INF',
                'codigo_registro' => 'CUP-2026-0035',
                'estado' => 'RECHAZADO',
                'observacion' => 'Documento principal rechazado por inconsistencia con datos personales.',
                'requisito_observado' => 'Certificado de nacimiento',
            ],
            [
                'ci' => '9501236',
                'nombres' => 'Franco Mauricio',
                'apellido_paterno' => 'Paredes',
                'apellido_materno' => 'Vaca',
                'fecha_nacimiento' => '2006-08-14',
                'sexo' => 'M',
                'direccion' => 'Camiri, zona universitaria',
                'telefono' => '72100136',
                'correo' => 'franco.paredes@postulantes.cup.test',
                'ciudad' => 'Camiri',
                'colegio_procedencia' => 'Colegio Técnico Camiri',
                'carrera_primera' => 'RYT',
                'carrera_segunda' => 'ROB',
                'codigo_registro' => 'CUP-2026-0036',
                'estado' => 'RECHAZADO',
                'observacion' => 'Pago rechazado por la pasarela y documentación incompleta.',
                'requisito_observado' => 'Comprobante de pago',
            ],
        ];
    }
}