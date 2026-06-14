<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU14_CalcularAprobacionCUP\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalcularAprobacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
