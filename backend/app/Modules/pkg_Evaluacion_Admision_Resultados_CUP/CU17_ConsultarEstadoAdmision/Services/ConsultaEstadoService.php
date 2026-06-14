<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU17_ConsultarEstadoAdmision\Services;

use App\Models\Postulante;
use App\Models\ResultadoAdmision;
use App\Support\Helpers\BitacoraHelper;
use RuntimeException;

class ConsultaEstadoService
{
    // CU17 solo consulta resultados ya publicados.
    public function consultarEstado(array $data, ?string $ipOrigen = null): array
    {
        $payload = $this->validarDatoConsulta($data);
        $postulante = $this->buscarPostulante($payload);
        $resultado = $this->validarResultadoPublicado($postulante);
        $respuesta = $this->prepararRespuestaPublica($postulante, $resultado);

        $this->registrarConsultaPublica($resultado, $ipOrigen);

        return $respuesta;
    }

    public function validarDatoConsulta(array $data): array
    {
        $codigoRegistro = trim((string) ($data['codigo_registro'] ?? ''));
        $ci = trim((string) ($data['ci'] ?? ''));

        if ($codigoRegistro === '' && $ci === '') {
            throw new RuntimeException('Debe proporcionar codigo de registro o CI para la consulta.', 422);
        }

        return [
            'codigo_registro' => $codigoRegistro !== '' ? $codigoRegistro : null,
            'ci' => $ci !== '' ? $ci : null,
        ];
    }

    public function buscarPostulante(array $data): Postulante
    {
        if ($data['codigo_registro']) {
            return $this->buscarPostulantePorCodigoOCoincidencia($data);
        }

        return $this->buscarPostulantePorCi($data['ci']);
    }

    public function validarResultadoPublicado(Postulante $postulante): ResultadoAdmision
    {
        $resultado = ResultadoAdmision::query()
            ->with(['gestion', 'carreraAdmitida'])
            ->where('postulante_id', $postulante->id)
            ->where('publicado', true)
            ->first();

        if (! $resultado) {
            throw new RuntimeException('El resultado aun no se encuentra publicado.', 422);
        }

        return $resultado;
    }

    public function obtenerResultadoAdmision(Postulante $postulante): ?ResultadoAdmision
    {
        return ResultadoAdmision::query()
            ->with(['gestion', 'carreraAdmitida'])
            ->where('postulante_id', $postulante->id)
            ->first();
    }

    public function obtenerCarreraAdmitida(ResultadoAdmision $resultado): ?string
    {
        return $resultado->carreraAdmitida?->nombre;
    }

    public function prepararRespuestaPublica(Postulante $postulante, ResultadoAdmision $resultado): array
    {
        $persona = $postulante->persona;

        return [
            'postulante' => trim(implode(' ', array_filter([
                $persona?->nombres,
                $persona?->apellido_paterno,
                $persona?->apellido_materno,
            ]))),
            'codigo_registro' => $postulante->codigo_registro,
            'gestion' => $resultado->gestion ? [
                'codigo' => $resultado->gestion->codigo,
                'nombre' => $resultado->gestion->nombre,
                'estado' => $resultado->gestion->estado,
            ] : null,
            'estado_admision' => $resultado->estado,
            'carrera_admitida' => $this->obtenerCarreraAdmitida($resultado),
            'opcion_admision' => $resultado->opcion_admision,
            'puntaje_admision' => (float) ($resultado->puntaje_admision ?? 0),
            'orden_merito' => $resultado->orden_merito,
            'observacion' => $resultado->observacion,
            'publicado_en' => optional($resultado->publicado_en)->toISOString(),
        ];
    }

    public function registrarConsultaPublica(ResultadoAdmision $resultado, ?string $ipOrigen = null): void
    {
        BitacoraHelper::registrar(
            null,
            'CONSULTAR',
            'RESULTADO_ADMISION',
            $resultado->id,
            'ADMISION',
            'Consulta publica de estado de admision.',
            null,
            [
                'gestion_id' => $resultado->gestion_id,
                'postulante_id' => $resultado->postulante_id,
            ],
            $ipOrigen
        );
    }

    private function buscarPostulantePorCodigoOCoincidencia(array $data): Postulante
    {
        $query = Postulante::query()
            ->with(['persona', 'gestion', 'resultadoAdmision.carreraAdmitida'])
            ->when(
                $data['codigo_registro'],
                fn ($subQuery) => $subQuery->whereRaw('LOWER(codigo_registro) = ?', [mb_strtolower($data['codigo_registro'])])
            )
            ->when(
                $data['ci'],
                fn ($subQuery) => $subQuery->whereHas('persona', function ($personaQuery) use ($data) {
                    $personaQuery->whereRaw('LOWER(ci) = ?', [mb_strtolower($data['ci'])]);
                })
            );

        $postulante = $query->first();

        if (! $postulante) {
            throw new RuntimeException('No se encontro un postulante con los datos proporcionados.', 404);
        }

        return $postulante;
    }

    private function buscarPostulantePorCi(string $ci): Postulante
    {
        $resultadoPublicado = ResultadoAdmision::query()
            ->with(['postulante.persona', 'postulante.gestion'])
            ->where('publicado', true)
            ->whereHas('postulante.persona', function ($query) use ($ci) {
                $query->whereRaw('LOWER(ci) = ?', [mb_strtolower($ci)]);
            })
            ->orderByDesc('publicado_en')
            ->orderByDesc('actualizado_en')
            ->first();

        if ($resultadoPublicado?->postulante) {
            return $resultadoPublicado->postulante;
        }

        $postulante = Postulante::query()
            ->with(['persona', 'gestion', 'resultadoAdmision.carreraAdmitida'])
            ->whereHas('persona', function ($query) use ($ci) {
                $query->whereRaw('LOWER(ci) = ?', [mb_strtolower($ci)]);
            })
            ->first();

        if (! $postulante) {
            throw new RuntimeException('No se encontro un postulante con los datos proporcionados.', 404);
        }

        if (! ResultadoAdmision::query()->where('postulante_id', $postulante->id)->where('publicado', true)->exists()) {
            throw new RuntimeException('El resultado aun no se encuentra publicado.', 422);
        }

        return $postulante;
    }
}
