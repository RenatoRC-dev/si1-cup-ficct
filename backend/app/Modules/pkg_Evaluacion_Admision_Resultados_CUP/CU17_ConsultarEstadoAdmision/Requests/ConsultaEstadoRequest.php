<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU17_ConsultarEstadoAdmision\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsultaEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo_registro' => ['nullable', 'string', 'max:60', 'required_without:ci'],
            'ci' => ['nullable', 'string', 'max:40', 'required_without:codigo_registro'],
        ];
    }
}
