<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests;

use Illuminate\Foundation\Http\FormRequest;
class UpdateBloqueHorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'turno_id' => ['sometimes', 'required', 'integer', 'exists:TURNO,id'],
            'nombre' => ['sometimes', 'required', 'string', 'max:80'],
            'hora_inicio' => ['sometimes', 'required', 'date_format:H:i'],
            'hora_fin' => ['sometimes', 'required', 'date_format:H:i'],
        ];
    }
}
