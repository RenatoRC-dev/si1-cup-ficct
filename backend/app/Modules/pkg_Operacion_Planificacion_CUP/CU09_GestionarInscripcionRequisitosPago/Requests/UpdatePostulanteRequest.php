<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostulanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['sometimes', 'required', 'integer', 'exists:GESTION,id'],
            'ciudad_id' => ['sometimes', 'required', 'integer', 'exists:CIUDAD,id'],
            'ci' => ['sometimes', 'required', 'string', 'max:30'],
            'nombres' => ['sometimes', 'required', 'string', 'max:120'],
            'apellido_paterno' => ['sometimes', 'required', 'string', 'max:120'],
            'apellido_materno' => ['sometimes', 'required', 'string', 'max:120'],
            'sexo' => ['sometimes', 'required', Rule::in(['F', 'M'])],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['sometimes', 'required', 'email:rfc', 'max:160'],
            'colegio_procedencia' => ['sometimes', 'required', 'string', 'max:180'],
            'carrera_primera_id' => ['sometimes', 'required', 'integer', 'exists:CARRERA,id'],
            'carrera_segunda_id' => ['nullable', 'integer', 'exists:CARRERA,id'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
