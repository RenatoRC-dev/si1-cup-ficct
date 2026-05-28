<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AsignarPostulantesGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'postulante_ids' => ['required', 'array', 'min:1'],
            'postulante_ids.*' => ['required', 'integer'],
        ];
    }
}
