<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarRequisitosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'requisitos' => ['required', 'array', 'min:1'],
            'requisitos.*.requisito_id' => ['required', 'integer', 'exists:REQUISITO,id'],
            'requisitos.*.estado' => ['required', Rule::in(['PENDIENTE', 'VALIDO', 'OBSERVADO', 'RECHAZADO'])],
            'requisitos.*.observacion' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
