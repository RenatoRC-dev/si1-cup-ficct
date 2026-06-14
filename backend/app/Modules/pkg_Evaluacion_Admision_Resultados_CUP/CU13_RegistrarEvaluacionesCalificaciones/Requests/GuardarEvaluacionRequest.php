<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarEvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['required', 'integer', 'min:1'],
            'gestion_materia_id' => ['required', 'integer', 'min:1'],
            'numero_evaluacion' => ['required', 'integer', 'between:1,3'],
            'nombre' => ['required', 'string', 'max:120'],
            'ponderacion' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
