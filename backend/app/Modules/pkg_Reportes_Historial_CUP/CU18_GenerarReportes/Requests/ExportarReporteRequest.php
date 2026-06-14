<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportarReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_reporte' => ['nullable', 'required_without:consulta_dinamica', 'string', Rule::in($this->tiposReporteValidos())],
            'formato' => ['required', 'string', Rule::in(['pdf', 'html', 'xls'])],
            'gestion_id' => ['nullable', 'integer', 'min:1'],
            'consulta_dinamica' => ['nullable', 'string', 'min:3', 'max:255'],
            'filtros' => ['nullable', 'array'],
            'filtros.carrera_id' => ['nullable', 'integer', 'min:1'],
            'filtros.grupo_id' => ['nullable', 'integer', 'min:1'],
            'filtros.materia_id' => ['nullable', 'integer', 'min:1'],
            'filtros.sexo' => ['nullable', 'string', 'max:1'],
            'filtros.ciudad_id' => ['nullable', 'integer', 'min:1'],
            'filtros.estado' => ['nullable', 'string', 'max:60'],
            'filtros.dia_semana' => ['nullable', 'string', 'max:20'],
            'filtros.turno_id' => ['nullable', 'integer', 'min:1'],
            'filtros.bloque_horario_id' => ['nullable', 'integer', 'min:1'],
            'filtros.limit' => ['nullable', 'integer', 'min:1', 'max:200'],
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
