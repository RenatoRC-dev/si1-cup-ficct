<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HabilitarPostulanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo_registro' => ['nullable', 'string', 'max:40'],
        ];
    }
}
