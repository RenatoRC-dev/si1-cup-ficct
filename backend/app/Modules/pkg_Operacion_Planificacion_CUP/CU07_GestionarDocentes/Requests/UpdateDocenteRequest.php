<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests;

use App\Models\Docente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $docente = Docente::query()->with('persona')->find($this->route('id'));

        return [
            'ci' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('PERSONA', 'ci')->ignore($docente?->persona?->id)],
            'nombres' => ['sometimes', 'required', 'string', 'max:120'],
            'apellido_paterno' => ['sometimes', 'required', 'string', 'max:120'],
            'apellido_materno' => ['sometimes', 'required', 'string', 'max:120'],
            'sexo' => ['sometimes', 'required', Rule::in(['F', 'M'])],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['sometimes', 'required', 'email:rfc', 'max:160', Rule::unique('PERSONA', 'correo')->ignore($docente?->persona?->id)],
            'codigo_docente' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('DOCENTE', 'codigo_docente')->ignore($docente?->id)],
        ];
    }
}
