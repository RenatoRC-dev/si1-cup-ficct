<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReporteVozRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'audio' => ['required', 'file', 'mimes:webm,wav,mp3,m4a,ogg', 'max:15360'],
            'gestion_id' => ['nullable', 'integer', 'min:1'],
            'carrera_id' => ['nullable', 'integer', 'min:1'],
            'grupo_id' => ['nullable', 'integer', 'min:1'],
            'materia_id' => ['nullable', 'integer', 'min:1'],
            'sexo' => ['nullable', 'string', 'max:1'],
            'ciudad_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'string', 'max:60'],
            'dia_semana' => ['nullable', 'string', 'max:20'],
            'turno_id' => ['nullable', 'integer', 'min:1'],
            'bloque_horario_id' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }
}
