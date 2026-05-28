<?php

namespace App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identificador' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'identificador.required' => 'El identificador es obligatorio.',
            'password.required' => 'La password es obligatoria.',
        ];
    }
}
