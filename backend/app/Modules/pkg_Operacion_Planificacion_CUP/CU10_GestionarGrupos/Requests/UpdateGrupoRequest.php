<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['sometimes', 'required', 'string', 'max:30'],
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'capacidad_maxima' => ['sometimes', 'required', 'integer', 'min:1', 'max:70'],
        ];
    }
}
