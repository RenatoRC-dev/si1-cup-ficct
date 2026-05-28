<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAsignacionAcademicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_id' => ['required', 'integer'],
            'grupo_materia_id' => ['required', 'integer'],
            'docente_gestion_id' => ['required', 'integer'],
            'aula_id' => ['required', 'integer'],
            'bloque_horario_id' => ['required', 'integer'],
            'dia_semana' => ['required', 'integer', 'between:1,7'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
