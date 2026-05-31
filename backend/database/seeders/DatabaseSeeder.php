<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Orden importante:
         * primero se cargan usuarios y catálogos base,
         * luego recursos operativos, postulantes, grupos y asignaciones.
         */
        $this->call([
            SeguridadSeeder::class,
            ConfiguracionAcademicaSeeder::class,
            RecursosOperacionSeeder::class,
            PostulantesSeeder::class,
            GruposSeeder::class,
            AsignacionesAcademicasSeeder::class,
        ]);
    }
}