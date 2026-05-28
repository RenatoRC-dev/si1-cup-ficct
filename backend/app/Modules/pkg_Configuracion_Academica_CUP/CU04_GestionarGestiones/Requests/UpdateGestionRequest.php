<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Requests;

use App\Models\Gestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $gestion = Gestion::query()->find($this->route('id'));

        return [
            'codigo' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('GESTION', 'codigo')->ignore($gestion?->id)],
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_fin' => ['sometimes', 'required', 'date', 'after_or_equal:fecha_inicio'],
            'capacidad_maxima_grupo' => ['sometimes', 'required', 'integer', 'min:1', 'max:70'],
            'nota_minima_aprobacion' => ['sometimes', 'required', 'numeric', 'between:0,100'],
            'estado' => ['nullable', Rule::in(['PLANIFICADA', 'ACTIVA', 'EVALUACION', 'ADMISION', 'PUBLICADA', 'CERRADA'])],
            'observacion' => ['nullable', 'string'],
        ];
    }
}
