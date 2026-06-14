<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarCalificacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['required', 'integer', 'min:1'],
            'grupo_materia_id' => ['required', 'integer', 'min:1'],
            'evaluacion_config_id' => ['required', 'integer', 'min:1'],
            'calificaciones' => ['required', 'array', 'min:1'],
            'calificaciones.*.postulante_id' => ['required', 'integer', 'min:1'],
            'calificaciones.*.nota' => ['required', 'numeric', 'between:0,100'],
        ];
    }
}
