<?php

namespace App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Requests\GuardarCalificacionRequest;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Requests\GuardarEvaluacionRequest;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Services\EvaluacionService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class EvaluacionController extends Controller
{
    public function __construct(private readonly EvaluacionService $evaluacionService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdminOrDocente($request, function () use ($request) {
            $filtros = $request->validate([
                'gestion_id' => ['nullable', 'integer', 'min:1'],
                'grupo_materia_id' => ['nullable', 'integer', 'min:1'],
            ]);

            return ApiResponse::success(
                $this->evaluacionService->listarEvaluaciones(
                    $filtros,
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->attributes->get('cup_roles', [])
                ),
                'Listado de evaluaciones obtenido correctamente.'
            );
        });
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdminOrDocente($request, fn () => ApiResponse::success(
            $this->evaluacionService->obtenerDetalleEvaluacion(
                $id,
                (int) $request->attributes->get('cup_usuario_id'),
                $request->attributes->get('cup_roles', [])
            ),
            'Detalle de evaluacion obtenido correctamente.'
        ));
    }

    public function store(GuardarEvaluacionRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->evaluacionService->crearEvaluacion(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Evaluacion registrada correctamente.',
            201
        ));
    }

    public function update(GuardarEvaluacionRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->evaluacionService->actualizarEvaluacion(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Evaluacion actualizada correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->evaluacionService->cambiarEstado(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado de la evaluacion actualizado correctamente.'
            );
        });
    }

    public function listarCatalogos(Request $request)
    {
        return $this->executeForAdminOrDocente($request, fn () => ApiResponse::success(
            $this->evaluacionService->listarCatalogos(
                (int) $request->attributes->get('cup_usuario_id'),
                $request->attributes->get('cup_roles', [])
            ),
            'Catalogos de evaluaciones obtenidos correctamente.'
        ));
    }

    public function consultarNotas(Request $request)
    {
        return $this->executeForAdminOrDocente($request, function () use ($request) {
            $filtros = $request->validate([
                'gestion_id' => ['required', 'integer', 'min:1'],
                'grupo_materia_id' => ['required', 'integer', 'min:1'],
                'evaluacion_config_id' => ['required', 'integer', 'min:1'],
            ]);

            return ApiResponse::success(
                $this->evaluacionService->consultarNotas(
                    $filtros,
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->attributes->get('cup_roles', [])
                ),
                'Notas consultadas correctamente.'
            );
        });
    }

    public function guardarCalificaciones(GuardarCalificacionRequest $request)
    {
        return $this->executeForAdminOrDocente($request, fn () => ApiResponse::success(
            $this->evaluacionService->guardarCalificaciones(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->attributes->get('cup_roles', []),
                $request->ip()
            ),
            'Calificaciones guardadas correctamente.'
        ));
    }

    private function executeForAdmin(Request $request, callable $callback)
    {
        try {
            $this->authorizeAdmin($request);

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function executeForAdminOrDocente(Request $request, callable $callback)
    {
        try {
            $this->authorizeAdminOrDocente($request);

            return $callback();
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    private function authorizeAdmin(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            throw new RuntimeException('No tiene permisos para configurar evaluaciones CUP.', 403);
        }
    }

    private function authorizeAdminOrDocente(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (
            ! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)
            && ! in_array('DOCENTE', $roles, true)
        ) {
            throw new RuntimeException('No tiene permisos para gestionar evaluaciones y notas.', 403);
        }
    }
}
