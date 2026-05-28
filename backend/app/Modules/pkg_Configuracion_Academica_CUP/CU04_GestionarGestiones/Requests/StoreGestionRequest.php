<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('GESTION', 'codigo')],
            'nombre' => ['required', 'string', 'max:120'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'capacidad_maxima_grupo' => ['required', 'integer', 'min:1', 'max:70'],
            'nota_minima_aprobacion' => ['required', 'numeric', 'between:0,100'],
            'estado' => ['nullable', Rule::in(['PLANIFICADA', 'ACTIVA', 'EVALUACION', 'ADMISION', 'PUBLICADA', 'CERRADA'])],
            'observacion' => ['nullable', 'string'],
        ];
    }
}
