<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pasarela_pago_id' => ['required', 'integer', 'exists:PASARELA_PAGO,id'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'codigo_transaccion' => ['nullable', 'string', 'max:160'],
            'referencia_externa' => ['nullable', 'string', 'max:200'],
            'url_comprobante' => ['nullable', 'string', 'max:2000'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'respuesta_pasarela' => ['nullable', 'array'],
            'estado' => ['nullable', Rule::in(['PENDIENTE'])],
        ];
    }
}
