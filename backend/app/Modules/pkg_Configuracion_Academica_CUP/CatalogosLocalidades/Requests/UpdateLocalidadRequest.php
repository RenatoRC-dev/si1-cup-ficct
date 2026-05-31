<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocalidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clasificacion_localidad_id' => ['sometimes', 'required', 'integer', Rule::exists('CLASIFICACION_LOCALIDAD', 'id')],
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
