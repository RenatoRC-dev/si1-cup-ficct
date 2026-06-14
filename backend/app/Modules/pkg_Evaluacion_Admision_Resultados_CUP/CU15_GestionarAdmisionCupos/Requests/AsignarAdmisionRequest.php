<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU15_GestionarAdmisionCupos\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AsignarAdmisionRequest extends FormRequest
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
