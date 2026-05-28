<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50', Rule::in(['MANANA', 'TARDE', 'NOCHE']), Rule::unique('TURNO', 'nombre')],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
