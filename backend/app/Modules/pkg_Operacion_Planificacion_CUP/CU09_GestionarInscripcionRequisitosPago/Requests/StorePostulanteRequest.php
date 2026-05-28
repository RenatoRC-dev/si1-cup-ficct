<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostulanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gestion_id' => ['required', 'integer', 'exists:GESTION,id'],
            'ciudad_id' => ['required', 'integer', 'exists:CIUDAD,id'],
            'ci' => ['required', 'string', 'max:30'],
            'nombres' => ['required', 'string', 'max:120'],
            'apellido_paterno' => ['required', 'string', 'max:120'],
            'apellido_materno' => ['required', 'string', 'max:120'],
            'sexo' => ['required', Rule::in(['F', 'M'])],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['required', 'email:rfc', 'max:160'],
            'colegio_procedencia' => ['required', 'string', 'max:180'],
            'carrera_primera_id' => ['required', 'integer', 'exists:CARRERA,id'],
            'carrera_segunda_id' => ['nullable', 'integer', 'exists:CARRERA,id'],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
