<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ci' => ['required', 'string', 'max:30', Rule::unique('PERSONA', 'ci')],
            'nombres' => ['required', 'string', 'max:120'],
            'apellido_paterno' => ['required', 'string', 'max:120'],
            'apellido_materno' => ['required', 'string', 'max:120'],
            'sexo' => ['required', Rule::in(['F', 'M'])],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['required', 'email:rfc', 'max:160', Rule::unique('PERSONA', 'correo')],
            'codigo_docente' => ['required', 'string', 'max:40', Rule::unique('DOCENTE', 'codigo_docente')],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
