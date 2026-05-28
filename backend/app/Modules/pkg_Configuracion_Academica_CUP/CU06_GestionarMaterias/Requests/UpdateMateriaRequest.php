<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Requests;

use App\Models\Materia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMateriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $materia = Materia::query()->find($this->route('id'));

        return [
            'codigo' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('MATERIA', 'codigo')->ignore($materia?->id)],
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
