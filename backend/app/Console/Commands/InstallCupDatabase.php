<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class InstallCupDatabase extends Command
{
    protected $signature = 'cup:install-db {--fresh : Reinstala la base de datos ejecutando nuevamente los scripts SQL}';

    protected $description = 'Instala la base de datos CUP ejecutando los scripts SQL existentes.';

    public function handle(): int
    {
        $connection = DB::connection();
        $isFresh = (bool) $this->option('fresh');

        if ($isFresh) {
            $this->warn('ADVERTENCIA: esta accion puede eliminar tablas y datos existentes de la base CUP.');

            if (! $this->confirm('¿Desea continuar?', false)) {
                $this->info('Operacion cancelada por el usuario.');

                return self::FAILURE;
            }

            $this->info('Reinstalando base de datos CUP en modo fresh...');
        } else {
            $this->info('Base de datos CUP: iniciando instalacion...');

            if ($this->cupTablesExist($connection)) {
                $this->warn('La base de datos CUP ya contiene tablas del proyecto.');
                $this->warn('No se ejecuto ningun script para evitar perdida accidental de datos.');
                $this->line('Si realmente desea recrear todo, ejecute: php artisan cup:install-db --fresh');

                return self::FAILURE;
            }
        }

        $files = [
            'Base_de_datos.sql',
            'Procedures_y_Triggers.sql',
        ];

        foreach ($files as $fileName) {
            $filePath = database_path('sql/'.$fileName);

            if (! File::exists($filePath)) {
                $this->error('No se encontro el archivo: '.$filePath);

                return self::FAILURE;
            }

            $this->info('Ejecutando '.$fileName.'...');

            try {
                $sql = File::get($filePath);
                $connection->unprepared($sql);
                $this->info($fileName.' ejecutado correctamente.');
            } catch (Throwable $exception) {
                $this->error('Error al ejecutar '.$fileName.'.');
                $this->error($exception->getMessage());

                return self::FAILURE;
            }
        }

        $this->info('Instalacion de base de datos CUP finalizada correctamente.');

        return self::SUCCESS;
    }

    private function cupTablesExist($connection): bool
    {
        $expectedTables = [
            'PERSONA',
            'USUARIO',
            'ROL',
            'GESTION',
            'CARRERA',
            'POSTULANTE',
            'GRUPO',
            'ASIGNACION_ACADEMICA',
            'BITACORA',
        ];

        $result = $connection->table('information_schema.tables')
            ->where('table_schema', 'public')
            ->whereIn('table_name', $expectedTables)
            ->count();

        return $result > 0;
    }
}
