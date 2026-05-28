<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Requests;

use App\Models\Carrera;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCarreraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carrera = Carrera::query()->find($this->route('id'));

        return [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('CARRERA', 'codigo')->ignore($carrera?->id)],
            'nombre' => ['required', 'string', 'max:160'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
