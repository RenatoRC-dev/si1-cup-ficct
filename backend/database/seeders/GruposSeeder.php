<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GruposSeeder extends Seeder
{
    public function run(): void
    {
        $gestionId = DB::table('GESTION')
            ->where('codigo', 'CUP-1-2026')
            ->value('id');

        if (! $gestionId) {
            throw new RuntimeException('Primero debe ejecutar ConfiguracionAcademicaSeeder: no existe la gestión CUP-1-2026.');
        }

        $postulantesHabilitados = DB::table('POSTULANTE')
            ->where('gestion_id', $gestionId)
            ->where('estado', 'HABILITADO')
            ->orderBy('codigo_registro')
            ->get(['id', 'codigo_registro']);

        if ($postulantesHabilitados->isEmpty()) {
            throw new RuntimeException('No existen postulantes habilitados para formar grupos. Ejecute primero PostulantesSeeder.');
        }

        $gestionMaterias = DB::table('GESTION_MATERIA')
            ->join('MATERIA', 'MATERIA.id', '=', 'GESTION_MATERIA.materia_id')
            ->where('GESTION_MATERIA.gestion_id', $gestionId)
            ->where('GESTION_MATERIA.estado', 'ACTIVO')
            ->where('MATERIA.estado', 'ACTIVO')
            ->orderBy('MATERIA.codigo')
            ->get([
                'GESTION_MATERIA.id as gestion_materia_id',
                'MATERIA.codigo',
                'MATERIA.nombre',
            ]);

        if ($gestionMaterias->count() < 4) {
            throw new RuntimeException('La gestión activa debe tener las materias base del CUP antes de crear grupos.');
        }

        /*
         * Para datos de prueba conviene formar grupos pequeños.
         * Así se puede ver mejor la asignación de postulantes y materias en la interfaz.
         */
        $capacidadPorGrupo = 10;
        $gruposNecesarios = (int) ceil($postulantesHabilitados->count() / $capacidadPorGrupo);

        $grupos = [];

        for ($i = 0; $i < $gruposNecesarios; $i++) {
            $letra = $this->letraGrupo($i);

            $codigoGrupo = 'CUP-1-2026-' . $letra;
            $nombreGrupo = 'Grupo ' . $letra . ' - CUP 1-2026';

            DB::table('GRUPO')->updateOrInsert(
                [
                    'gestion_id' => $gestionId,
                    'codigo' => $codigoGrupo,
                ],
                [
                    'nombre' => $nombreGrupo,
                    'capacidad_maxima' => $capacidadPorGrupo,
                    'estado' => 'ACTIVO',
                    'creado_en' => now(),
                    'actualizado_en' => now(),
                ]
            );

            $grupoId = DB::table('GRUPO')
                ->where('gestion_id', $gestionId)
                ->where('codigo', $codigoGrupo)
                ->value('id');

            $grupos[] = [
                'id' => $grupoId,
                'codigo' => $codigoGrupo,
                'nombre' => $nombreGrupo,
            ];
        }

        /*
         * Cada grupo debe cursar las materias base de la gestión.
         * Esto prepara el camino para asignar docentes y horarios después.
         */
        foreach ($grupos as $grupo) {
            foreach ($gestionMaterias as $gestionMateria) {
                DB::table('GRUPO_MATERIA')->updateOrInsert(
                    [
                        'grupo_id' => $grupo['id'],
                        'gestion_materia_id' => $gestionMateria->gestion_materia_id,
                    ],
                    [
                        'creado_en' => now(),
                    ]
                );
            }
        }

        /*
         * Distribución simple y controlada:
         * los postulantes habilitados se reparten por orden de código de registro.
         */
        $postulantesPorGrupo = $postulantesHabilitados->chunk($capacidadPorGrupo);

        foreach ($postulantesPorGrupo as $indiceGrupo => $postulantes) {
            if (! isset($grupos[$indiceGrupo])) {
                continue;
            }

            foreach ($postulantes as $postulante) {
                DB::table('GRUPO_POSTULANTE')->updateOrInsert(
                    [
                        'postulante_id' => $postulante->id,
                    ],
                    [
                        'grupo_id' => $grupos[$indiceGrupo]['id'],
                        'fecha_asignacion' => now(),
                    ]
                );
            }
        }
    }

    private function letraGrupo(int $indice): string
    {
        $letras = range('A', 'Z');

        if (isset($letras[$indice])) {
            return $letras[$indice];
        }

        return 'G' . ($indice + 1);
    }
}