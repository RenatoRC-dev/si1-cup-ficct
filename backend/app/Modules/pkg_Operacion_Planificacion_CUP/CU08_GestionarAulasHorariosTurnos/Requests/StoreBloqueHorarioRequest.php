<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBloqueHorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'turno_id' => ['required', 'integer', 'exists:TURNO,id'],
            'nombre' => ['required', 'string', 'max:80'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
