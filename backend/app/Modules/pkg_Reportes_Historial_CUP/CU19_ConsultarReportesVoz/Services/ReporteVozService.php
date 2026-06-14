<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Services;

use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteDashboardService;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Services\ReporteDinamicoService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ReporteVozService
{
    public function __construct(
        private readonly GroqTranscripcionService $groqTranscripcionService,
        private readonly ReporteDinamicoService $reporteDinamicoService,
        private readonly ReporteDashboardService $reporteDashboardService
    ) {
    }

    public function consultarPorVoz(array $data, array $roles, int $actorId, ?string $ipOrigen = null): array
    {
        // CU19 usa Groq solo para transcribir; la logica del reporte sigue en CU18.
        $this->validarRol($roles);
        $consulta = $this->transcribirConsulta($data['audio']);
        $resultado = $this->ejecutarConsultaDinamica($consulta, $data);
        $oculto = $this->ocultarTranscripcion($resultado);

        $this->registrarBitacora(
            $actorId,
            $data['gestion_id'] ?? null,
            $oculto['intencion'] ?? null,
            $ipOrigen
        );

        return $oculto;
    }

    public function validarRol(array $roles): void
    {
        $rol = $this->reporteDashboardService->resolverRol($roles);

        if (! in_array($rol, ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'], true)) {
            throw new RuntimeException('No tiene permisos para consultar reportes por voz.', 403);
        }
    }

    public function transcribirConsulta(UploadedFile $audio): string
    {
        return $this->groqTranscripcionService->transcribirAudio($audio);
    }

    public function ejecutarConsultaDinamica(string $consulta, array $data): array
    {
        return $this->reporteDinamicoService->consultar([
            'consulta' => $consulta,
            'gestion_id' => $data['gestion_id'] ?? null,
            'carrera_id' => $data['carrera_id'] ?? null,
            'grupo_id' => $data['grupo_id'] ?? null,
            'materia_id' => $data['materia_id'] ?? null,
            'sexo' => $data['sexo'] ?? null,
            'ciudad_id' => $data['ciudad_id'] ?? null,
            'estado' => $data['estado'] ?? null,
            'dia_semana' => $data['dia_semana'] ?? null,
            'turno_id' => $data['turno_id'] ?? null,
            'bloque_horario_id' => $data['bloque_horario_id'] ?? null,
            'limit' => $data['limit'] ?? null,
        ]);
    }

    public function ocultarTranscripcion(array $resultado): array
    {
        return [
            'modo' => 'voz',
            'intencion' => $resultado['intencion'] ?? null,
            'resumen' => $resultado['resumen'] ?? '',
            'columnas' => $resultado['columnas'] ?? [],
            'filas' => $resultado['filas'] ?? [],
            'total' => $resultado['total'] ?? 0,
            'filtros_detectados' => $resultado['filtros_detectados'] ?? [],
        ];
    }

    public function registrarBitacora(int $actorId, ?int $gestionId, ?string $intencion, ?string $ipOrigen = null): void
    {
        $this->reporteDashboardService->registrarBitacora(
            $actorId,
            'Reporte por voz generado.',
            $gestionId,
            ['intencion' => $intencion, 'modo' => 'voz'],
            $ipOrigen
        );
    }
}
