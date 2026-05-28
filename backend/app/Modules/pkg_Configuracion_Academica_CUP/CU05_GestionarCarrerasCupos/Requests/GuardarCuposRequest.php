<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCuposRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cupos' => ['required', 'array', 'min:1'],
            'cupos.*.carrera_id' => ['required', 'integer', 'exists:CARRERA,id'],
            'cupos.*.cupo' => ['required', 'integer', 'min:1'],
            'cupos.*.estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
