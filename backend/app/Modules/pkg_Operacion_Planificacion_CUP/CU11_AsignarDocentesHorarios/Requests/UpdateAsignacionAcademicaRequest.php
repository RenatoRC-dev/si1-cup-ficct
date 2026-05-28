<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAsignacionAcademicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_id' => ['sometimes', 'required', 'integer'],
            'grupo_materia_id' => ['sometimes', 'required', 'integer'],
            'docente_gestion_id' => ['sometimes', 'required', 'integer'],
            'aula_id' => ['sometimes', 'required', 'integer'],
            'bloque_horario_id' => ['sometimes', 'required', 'integer'],
            'dia_semana' => ['sometimes', 'required', 'integer', 'between:1,7'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
