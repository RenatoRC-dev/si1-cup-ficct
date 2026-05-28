<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests;

use App\Models\Aula;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $aula = Aula::query()->find($this->route('id'));

        return [
            'codigo' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('AULA', 'codigo')->ignore($aula?->id)],
            'capacidad' => ['sometimes', 'required', 'integer', 'min:1'],
            'piso' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }
}
