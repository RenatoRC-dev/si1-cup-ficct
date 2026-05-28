<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password_actual' => ['required', 'string'],
            'password_nueva' => ['required', 'string', 'min:8', 'same:password_confirmacion'],
            'password_confirmacion' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_actual.required' => 'La contraseña actual es obligatoria.',
            'password_nueva.required' => 'La nueva contraseña es obligatoria.',
            'password_nueva.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password_nueva.same' => 'La confirmación de contraseña no coincide.',
            'password_confirmacion.required' => 'La confirmación de contraseña es obligatoria.',
        ];
    }
}
