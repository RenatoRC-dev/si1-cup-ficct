<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AsignacionesAcademicasSeeder extends Seeder
{
    public function run(): void
    {
        $gestion = DB::table('GESTION')
            ->where('codigo', 'CUP-1-2026')
            ->first();

        if (! $gestion) {
            throw new RuntimeException('Primero debe ejecutar ConfiguracionAcademicaSeeder: no existe la gestión CUP-1-2026.');
        }

        $grupos = DB::table('GRUPO')
            ->where('gestion_id', $gestion->id)
            ->where('estado', 'ACTIVO')
            ->orderBy('codigo')
            ->get();

        if ($grupos->isEmpty()) {
            throw new RuntimeException('Primero debe ejecutar GruposSeeder: no existen grupos activos para la gestión CUP-1-2026.');
        }

        /*
         * Cada grupo tendrá una asignación por materia base:
         * Matemáticas, Física, Computación e Inglés.
         *
         * Los bloques representan solo la franja horaria.
         * El día se define aquí en la asignación académica.
         */
        $planesPorGrupo = [
            [
                'MAT' => [
                    'docente' => 'DOC-001',
                    'aula' => 'A-101',
                    'bloque' => 'M1 - 08:00 a 09:30',
                    'dia' => 1,
                ],
                'FIS' => [
                    'docente' => 'DOC-004',
                    'aula' => 'A-102',
                    'bloque' => 'M1 - 08:00 a 09:30',
                    'dia' => 2,
                ],
                'COM' => [
                    'docente' => 'DOC-003',
                    'aula' => 'LAB-1',
                    'bloque' => 'M2 - 09:45 a 11:15',
                    'dia' => 3,
                ],
                'ING' => [
                    'docente' => 'DOC-002',
                    'aula' => 'A-103',
                    'bloque' => 'M2 - 09:45 a 11:15',
                    'dia' => 4,
                ],
            ],
            [
                'MAT' => [
                    'docente' => 'DOC-006',
                    'aula' => 'A-201',
                    'bloque' => 'T1 - 14:00 a 15:30',
                    'dia' => 1,
                ],
                'FIS' => [
                    'docente' => 'DOC-010',
                    'aula' => 'A-202',
                    'bloque' => 'T1 - 14:00 a 15:30',
                    'dia' => 2,
                ],
                'COM' => [
                    'docente' => 'DOC-007',
                    'aula' => 'LAB-2',
                    'bloque' => 'T2 - 15:45 a 17:15',
                    'dia' => 3,
                ],
                'ING' => [
                    'docente' => 'DOC-012',
                    'aula' => 'A-102',
                    'bloque' => 'T2 - 15:45 a 17:15',
                    'dia' => 4,
                ],
            ],
            [
                'MAT' => [
                    'docente' => 'DOC-009',
                    'aula' => 'AUD-FICCT',
                    'bloque' => 'M3 - 11:30 a 13:00',
                    'dia' => 1,
                ],
                'FIS' => [
                    'docente' => 'DOC-007',
                    'aula' => 'LAB-ROB',
                    'bloque' => 'T3 - 17:30 a 19:00',
                    'dia' => 2,
                ],
                'COM' => [
                    'docente' => 'DOC-011',
                    'aula' => 'LAB-1',
                    'bloque' => 'N1 - 19:00 a 20:15',
                    'dia' => 3,
                ],
                'ING' => [
                    'docente' => 'DOC-008',
                    'aula' => 'A-201',
                    'bloque' => 'N1 - 19:00 a 20:15',
                    'dia' => 4,
                ],
            ],
            [
                'MAT' => [
                    'docente' => 'DOC-001',
                    'aula' => 'A-101',
                    'bloque' => 'M1 - 08:00 a 09:30',
                    'dia' => 5,
                ],
                'FIS' => [
                    'docente' => 'DOC-004',
                    'aula' => 'A-102',
                    'bloque' => 'M2 - 09:45 a 11:15',
                    'dia' => 5,
                ],
                'COM' => [
                    'docente' => 'DOC-005',
                    'aula' => 'LAB-1',
                    'bloque' => 'T1 - 14:00 a 15:30',
                    'dia' => 5,
                ],
                'ING' => [
                    'docente' => 'DOC-002',
                    'aula' => 'A-103',
                    'bloque' => 'T2 - 15:45 a 17:15',
                    'dia' => 5,
                ],
            ],
        ];

        if ($grupos->count() > count($planesPorGrupo)) {
            throw new RuntimeException('Este seeder tiene planificación preparada hasta 4 grupos. Reduzca grupos o amplíe los planes horarios.');
        }

        foreach ($grupos as $index => $grupo) {
            $plan = $planesPorGrupo[$index];

            foreach ($plan as $codigoMateria => $datosAsignacion) {
                $grupoMateriaId = $this->buscarGrupoMateria((int) $grupo->id, $codigoMateria);
                $docenteGestionId = $this->buscarDocenteGestion(
                    $datosAsignacion['docente'],
                    (int) $gestion->id,
                    $codigoMateria
                );
                $aulaId = $this->buscarAulaActiva($datosAsignacion['aula']);
                $bloqueHorarioId = $this->buscarBloqueActivo($datosAsignacion['bloque']);

                DB::table('ASIGNACION_ACADEMICA')->updateOrInsert(
                    [
                        'gestion_id' => $gestion->id,
                        'grupo_materia_id' => $grupoMateriaId,
                    ],
                    [
                        'docente_gestion_id' => $docenteGestionId,
                        'aula_id' => $aulaId,
                        'bloque_horario_id' => $bloqueHorarioId,
                        'dia_semana' => $datosAsignacion['dia'],
                        'fecha_inicio' => $gestion->fecha_inicio,
                        'fecha_fin' => $gestion->fecha_fin,
                        'estado' => 'ACTIVO',
                        'creado_en' => now(),
                        'actualizado_en' => now(),
                    ]
                );
            }
        }
    }

    private function buscarGrupoMateria(int $grupoId, string $codigoMateria): int
    {
        $grupoMateriaId = DB::table('GRUPO_MATERIA')
            ->join('GESTION_MATERIA', 'GESTION_MATERIA.id', '=', 'GRUPO_MATERIA.gestion_materia_id')
            ->join('MATERIA', 'MATERIA.id', '=', 'GESTION_MATERIA.materia_id')
            ->where('GRUPO_MATERIA.grupo_id', $grupoId)
            ->where('MATERIA.codigo', $codigoMateria)
            ->value('GRUPO_MATERIA.id');

        if (! $grupoMateriaId) {
            throw new RuntimeException("No existe GRUPO_MATERIA para la materia {$codigoMateria} en el grupo {$grupoId}.");
        }

        return (int) $grupoMateriaId;
    }

    private function buscarDocenteGestion(string $codigoDocente, int $gestionId, string $codigoMateria): int
    {
        $docenteGestion = DB::table('DOCENTE_GESTION')
            ->join('DOCENTE', 'DOCENTE.id', '=', 'DOCENTE_GESTION.docente_id')
            ->join('DOCENTE_MATERIA', 'DOCENTE_MATERIA.docente_id', '=', 'DOCENTE.id')
            ->join('MATERIA', 'MATERIA.id', '=', 'DOCENTE_MATERIA.materia_id')
            ->where('DOCENTE.codigo_docente', $codigoDocente)
            ->where('DOCENTE_GESTION.gestion_id', $gestionId)
            ->where('DOCENTE_GESTION.estado_contratacion', 'CONTRATADO')
            ->where('MATERIA.codigo', $codigoMateria)
            ->select('DOCENTE_GESTION.id')
            ->first();

        if (! $docenteGestion) {
            throw new RuntimeException("El docente {$codigoDocente} no está contratado o no está habilitado para {$codigoMateria}.");
        }

        return (int) $docenteGestion->id;
    }

    private function buscarAulaActiva(string $codigoAula): int
    {
        $aulaId = DB::table('AULA')
            ->where('codigo', $codigoAula)
            ->where('estado', 'ACTIVO')
            ->value('id');

        if (! $aulaId) {
            throw new RuntimeException("No existe aula activa con código {$codigoAula}.");
        }

        return (int) $aulaId;
    }

    private function buscarBloqueActivo(string $nombreBloque): int
    {
        $bloqueId = DB::table('BLOQUE_HORARIO')
            ->where('nombre', $nombreBloque)
            ->where('estado', 'ACTIVO')
            ->value('id');

        if (! $bloqueId) {
            throw new RuntimeException("No existe bloque horario activo: {$nombreBloque}.");
        }

        return (int) $bloqueId;
    }
}