<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pago_id' => ['required', 'integer', 'exists:PAGO,id'],
            'codigo_transaccion' => ['required', 'string', 'max:160'],
            'fecha_confirmacion' => ['nullable', 'date'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'respuesta_pasarela' => ['nullable', 'array'],
        ];
    }
}
