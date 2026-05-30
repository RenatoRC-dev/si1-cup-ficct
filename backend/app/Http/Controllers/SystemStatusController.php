<?php

namespace App\Http\Controllers;

use App\Support\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class SystemStatusController extends Controller
{
    public function root()
    {
        return response()->json([
            'success' => true,
            'message' => 'Backend CUP FICCT running.',
        ]);
    }

    public function health()
    {
        return ApiResponse::success(
            [
                'app' => 'CUP FICCT API',
                'status' => 'running',
            ],
            'Backend CUP FICCT funcionando correctamente.'
        );
    }

    public function dbCheck()
    {
        try {
            DB::selectOne('SELECT 1 AS ok');

            return ApiResponse::success(
                [
                    'database' => DB::connection()->getDatabaseName(),
                    'connection' => DB::getDefaultConnection(),
                ],
                'Conexion a PostgreSQL correcta.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return ApiResponse::error(
                'No se pudo conectar a PostgreSQL.',
                ['code' => 'db_connection_failed'],
                500
            );
        }
    }
}
