<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarContratacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['required', 'integer', 'exists:GESTION,id'],
            'max_grupos_asignables' => ['required', 'integer', 'between:1,4'],
            'fecha_contratacion' => ['nullable', 'date'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
