<?php

namespace App\Support\Helpers;

use App\Models\Bitacora;

class BitacoraHelper
{
    public static function registrar(
        ?int $usuarioId,
        string $accion,
        ?string $tablaAfectada = null,
        ?int $registroId = null,
        ?string $modulo = null,
        ?string $descripcion = null,
        $datosAntes = null,
        $datosDespues = null,
        ?string $ipOrigen = null
    ): Bitacora {
        return Bitacora::query()->create([
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'tabla_afectada' => $tablaAfectada,
            'registro_id' => $registroId,
            'modulo' => $modulo,
            'descripcion' => $descripcion,
            'datos_antes' => is_array($datosAntes) ? $datosAntes : null,
            'datos_despues' => is_array($datosDespues) ? $datosDespues : null,
            'ip_origen' => $ipOrigen,
            'creado_en' => now(),
        ]);
    }
}
