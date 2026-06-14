<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU20_ConsultarHistorialGestiones\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HistorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestiones' => ['nullable', 'array', 'min:2'],
            'gestiones.*' => ['integer', 'min:1'],
            'carrera_id' => ['nullable', 'integer', 'min:1'],
            'materia_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
