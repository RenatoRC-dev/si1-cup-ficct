<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarPerfilAcademicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'especialidad_ids' => ['required', 'array'],
            'especialidad_ids.*' => ['integer'],
            'materia_ids' => ['required', 'array'],
            'materia_ids.*' => ['integer'],
        ];
    }
}
