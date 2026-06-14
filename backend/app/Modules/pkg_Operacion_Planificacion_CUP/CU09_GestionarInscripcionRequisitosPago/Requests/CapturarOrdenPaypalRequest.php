<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CapturarOrdenPaypalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pago_id' => ['required', 'integer', 'exists:PAGO,id'],
            'order_id' => ['required', 'string', 'max:200'],
            'postulante_id' => ['nullable', 'integer', 'exists:POSTULANTE,id'],
            'codigo_registro' => ['nullable', 'string', 'max:120'],
            'ci' => ['nullable', 'string', 'max:30'],
        ];
    }
}
