<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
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
            'tipo_reporte' => ['nullable', 'string', Rule::in($this->tiposReporteValidos())],
        ];
    }

    private function tiposReporteValidos(): array
    {
        return [
            'resumen_operativo',
            'aulas_libres',
            'ocupacion_grupos',
            'pagos_requisitos',
            'notas_faltantes',
            'ranking_postulantes',
            'rendimiento_materia',
            'admision_carrera',
            'aprobados_sin_cupo',
            'demanda_carrera',
            'genero_procedencia',
            'admitidos_procedencia',
            'embudo_cup',
        ];
    }
}
