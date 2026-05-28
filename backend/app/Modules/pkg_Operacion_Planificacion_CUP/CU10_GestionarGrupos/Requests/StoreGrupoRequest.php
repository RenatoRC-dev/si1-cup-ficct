<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['required', 'integer'],
            'codigo' => ['required', 'string', 'max:30'],
            'nombre' => ['required', 'string', 'max:120'],
            'capacidad_maxima' => ['nullable', 'integer', 'min:1', 'max:70'],
        ];
    }
}
