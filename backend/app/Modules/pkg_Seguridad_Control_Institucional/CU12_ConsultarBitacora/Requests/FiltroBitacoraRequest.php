<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU12_ConsultarBitacora\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltroBitacoraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'usuario_id' => ['nullable', 'integer'],
            'accion' => ['nullable', 'string', 'max:40'],
            'modulo' => ['nullable', 'string', 'max:120'],
            'tabla_afectada' => ['nullable', 'string', 'max:120'],
        ];
    }
}
