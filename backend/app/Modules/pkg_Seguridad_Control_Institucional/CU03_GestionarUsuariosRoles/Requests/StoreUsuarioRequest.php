<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ci' => ['required', 'string', 'max:30', Rule::unique('PERSONA', 'ci')],
            'nombres' => ['required', 'string', 'max:120'],
            'apellido_paterno' => ['required', 'string', 'max:120'],
            'apellido_materno' => ['required', 'string', 'max:120'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'sexo' => ['required', Rule::in(['F', 'M'])],
            'direccion' => ['nullable', 'string', 'max:250'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['required', 'email', 'max:160', Rule::unique('PERSONA', 'correo')],
            'username' => ['required', 'string', 'max:80', Rule::unique('USUARIO', 'username')],
            'password' => ['required', 'string', 'min:8'],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
            'debe_cambiar_password' => ['nullable', 'boolean'],
            'rol_id' => ['required', 'integer', 'exists:ROL,id'],
        ];
    }
}
