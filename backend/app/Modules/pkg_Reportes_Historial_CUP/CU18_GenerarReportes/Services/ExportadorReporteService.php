<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services;

use App\Models\Gestion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use RuntimeException;

class ExportadorReporteService
{
    public function __construct(
        private readonly ReporteDashboardService $reporteDashboardService,
        private readonly ReporteAcademicoService $reporteAcademicoService,
        private readonly ReporteAdministrativoService $reporteAdministrativoService,
        private readonly ReporteDinamicoService $reporteDinamicoService
    ) {
    }

    public function exportar(array $payload, array $roles, ?int $actorId = null, ?string $ipOrigen = null): Response
    {
        $actor = $this->reporteDashboardService->resolverRol($roles);
        $formato = $payload['formato'];
        $filtros = array_merge($payload['filtros'] ?? [], [
            'gestion_id' => $payload['gestion_id'] ?? ($payload['filtros']['gestion_id'] ?? null),
        ]);

        $reporte = ! empty($payload['consulta_dinamica'])
            ? $this->armarExportacionDinamica($payload['consulta_dinamica'], $filtros)
            : $this->armarExportacionEstatica((string) $payload['tipo_reporte'], $filtros, $actor);

        if ($actorId) {
            $this->reporteDashboardService->registrarBitacora(
                $actorId,
                'Reporte exportado.',
                $reporte['gestion']['id'] ?? null,
                [
                    'tipo_reporte' => $reporte['tipo_reporte'],
                    'formato' => $formato,
                ],
                $ipOrigen
            );
        }

        $html = $this->renderHtml($reporte, $actor, $formato);
        $nombreBase = $this->slug($reporte['tipo_reporte'].'-'.$reporte['gestion']['codigo']);

        return match ($formato) {
            'html' => response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'inline; filename="'.$nombreBase.'.html"',
            ]),
            'xls' => response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$nombreBase.'.xls"',
            ]),
            'pdf' => $this->exportarPdf($html, $nombreBase),
            default => throw new RuntimeException('Formato de exportacion no valido.', 422),
        };
    }

    private function armarExportacionEstatica(string $tipoReporte, array $filtros, string $actor): array
    {
        $reportesOperativos = [
            'resumen_operativo',
            'aulas_libres',
            'ocupacion_grupos',
            'pagos_requisitos',
            'notas_faltantes',
        ];

        if (in_array($tipoReporte, $reportesOperativos, true)) {
            if ($actor !== 'ADMINISTRADOR_ACADEMICO') {
                throw new RuntimeException('La autoridad academica no puede exportar reportes operativos internos.', 403);
            }

            return $this->reporteAdministrativoService->generarReporte($tipoReporte, $filtros);
        }

        return $this->reporteAcademicoService->generarReporte($tipoReporte, $filtros);
    }

    private function armarExportacionDinamica(string $consulta, array $filtros): array
    {
        $resultado = $this->reporteDinamicoService->consultar([
            'consulta' => $consulta,
            ...$filtros,
        ]);

        $gestion = null;

        if (! empty($filtros['gestion_id'])) {
            $gestion = Gestion::query()->find((int) $filtros['gestion_id']);
        }

        return [
            'gestion' => $gestion ? [
                'id' => $gestion->id,
                'codigo' => $gestion->codigo,
                'nombre' => $gestion->nombre,
            ] : [
                'id' => $filtros['gestion_id'] ?? null,
                'codigo' => 'DINAMICO',
                'nombre' => 'Consulta dinamica',
            ],
            'tipo_reporte' => 'consulta_dinamica',
            'titulo' => 'Consulta dinamica escrita',
            'resumen' => [
                'intencion' => $resultado['intencion'],
                'descripcion' => $resultado['resumen'],
            ],
            'columnas' => collect($resultado['columnas'])->map(fn ($columna) => [
                'key' => $columna,
                'label' => ucwords(str_replace('_', ' ', $columna)),
            ])->all(),
            'filas' => $resultado['filas'],
            'total' => $resultado['total'],
            'filtros_detectados' => $resultado['filtros_detectados'],
        ];
    }

    private function exportarPdf(string $html, string $nombreBase): Response
    {
        if (! class_exists(Pdf::class)) {
            throw new RuntimeException('La exportacion PDF requiere instalar barryvdh/laravel-dompdf. Use HTML o Excel mientras se instala la dependencia.', 422);
        }

        return Pdf::loadHTML($html)->download($nombreBase.'.pdf');
    }

    private function renderHtml(array $reporte, string $actor, string $formato): string
    {
        $columnas = $reporte['columnas'] ?? [];
        $filas = $reporte['filas'] ?? [];
        $resumen = $reporte['resumen'] ?? [];
        $filtros = $reporte['filtros_detectados'] ?? [];

        $thead = collect($columnas)->map(fn ($columna) => '<th>'.$columna['label'].'</th>')->implode('');
        $tbody = collect($filas)->map(function ($fila) use ($columnas) {
            $celdas = collect($columnas)->map(function ($columna) use ($fila) {
                $valor = $fila[$columna['key']] ?? '';
                if (is_array($valor)) {
                    $valor = implode(', ', $valor);
                }

                return '<td>'.e((string) $valor).'</td>';
            })->implode('');

            return '<tr>'.$celdas.'</tr>';
        })->implode('');

        if ($tbody === '') {
            $tbody = '<tr><td colspan="'.max(count($columnas), 1).'">No hay datos para exportar.</td></tr>';
        }

        $resumenHtml = collect($resumen)->map(function ($valor, $clave) {
            $texto = is_array($valor) ? json_encode($valor) : (string) $valor;

            return '<div class="kpi"><strong>'.e(ucwords(str_replace('_', ' ', $clave))).'</strong><span>'.e($texto).'</span></div>';
        })->implode('');

        $filtrosHtml = collect($filtros)->map(function ($valor, $clave) {
            $texto = is_array($valor) ? json_encode($valor) : (string) $valor;

            return '<li><strong>'.e(ucwords(str_replace('_', ' ', $clave))).':</strong> '.e($texto).'</li>';
        })->implode('');

        $fecha = now()->format('d/m/Y H:i');
        $gest = $reporte['gestion']['nombre'] ?? 'Gestion no definida';
        $codigo = $reporte['gestion']['codigo'] ?? 'SIN-CODIGO';

        return <<<HTML
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>{$reporte['titulo']}</title>
  <style>
    body { font-family: Arial, sans-serif; color: #17314f; margin: 28px; }
    .header { border-bottom: 3px solid #1f5fae; padding-bottom: 14px; margin-bottom: 20px; }
    .header h1 { margin: 0 0 6px; font-size: 28px; }
    .header p { margin: 4px 0; color: #526b87; }
    .kpis { display: flex; flex-wrap: wrap; gap: 12px; margin: 20px 0; }
    .kpi { min-width: 180px; padding: 12px 14px; border: 1px solid #d9e3ef; border-radius: 14px; background: #f8fbff; }
    .kpi strong { display: block; margin-bottom: 6px; }
    .section-title { margin: 24px 0 10px; font-size: 18px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d9e3ef; padding: 10px 12px; text-align: left; }
    th { background: #eef4fb; text-transform: uppercase; font-size: 12px; }
    .meta, .filters { margin: 12px 0; }
    .filters ul { margin: 8px 0 0; padding-left: 18px; }
    .footer { margin-top: 26px; font-size: 12px; color: #5e7690; border-top: 1px solid #d9e3ef; padding-top: 10px; }
    @media print { body { margin: 12px; } .footer { position: fixed; bottom: 0; width: 100%; } }
  </style>
</head>
<body>
  <div class="header">
    <p>FICCT / CUP</p>
    <h1>{$reporte['titulo']}</h1>
    <p>Gestion: {$codigo} - {$gest}</p>
    <p>Rol: {$actor} | Fecha de generacion: {$fecha} | Formato: {$formato}</p>
  </div>

  <div class="meta">
    <strong>Total de filas:</strong> {$reporte['total']}
  </div>

  <div class="kpis">
    {$resumenHtml}
  </div>

  <div class="filters">
    <strong>Filtros aplicados</strong>
    <ul>{$filtrosHtml}</ul>
  </div>

  <h2 class="section-title">Detalle del reporte</h2>
  <table>
    <thead><tr>{$thead}</tr></thead>
    <tbody>{$tbody}</tbody>
  </table>

  <div class="footer">
    Reporte institucional CUP FICCT. Exportado desde el modulo de reportes e historial academico.
  </div>
</body>
</html>
HTML;
    }

    private function slug(string $texto): string
    {
        $texto = mb_strtolower($texto);
        $texto = preg_replace('/[^a-z0-9]+/i', '-', $texto) ?? $texto;

        return trim($texto, '-') ?: 'reporte-cup';
    }
}
