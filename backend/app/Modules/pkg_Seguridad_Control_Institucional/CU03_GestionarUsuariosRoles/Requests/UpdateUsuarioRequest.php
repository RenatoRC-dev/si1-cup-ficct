<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Requests;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $usuario = Usuario::query()->find($this->route('id'));
        $personaId = $usuario?->persona_id;
        $usuarioId = $usuario?->id;

        return [
            'ci' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('PERSONA', 'ci')->ignore($personaId)],
            'nombres' => ['sometimes', 'required', 'string', 'max:120'],
            'apellido_paterno' => ['sometimes', 'required', 'string', 'max:120'],
            'apellido_materno' => ['sometimes', 'required', 'string', 'max:120'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'sexo' => ['sometimes', 'required', Rule::in(['F', 'M'])],
            'direccion' => ['nullable', 'string', 'max:250'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['sometimes', 'required', 'email', 'max:160', Rule::unique('PERSONA', 'correo')->ignore($personaId)],
            'username' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('USUARIO', 'username')->ignore($usuarioId)],
            'password' => ['nullable', 'string', 'min:8'],
            'debe_cambiar_password' => ['nullable', 'boolean'],
        ];
    }
}
