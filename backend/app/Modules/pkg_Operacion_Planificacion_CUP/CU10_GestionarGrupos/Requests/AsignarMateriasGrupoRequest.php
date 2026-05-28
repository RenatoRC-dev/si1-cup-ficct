<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AsignarMateriasGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_materia_ids' => ['required', 'array', 'min:1'],
            'gestion_materia_ids.*' => ['required', 'integer'],
        ];
    }
}
