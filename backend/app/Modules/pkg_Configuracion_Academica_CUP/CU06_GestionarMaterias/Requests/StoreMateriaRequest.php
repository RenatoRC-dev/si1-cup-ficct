<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMateriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('MATERIA', 'codigo')],
            'nombre' => ['required', 'string', 'max:120'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
