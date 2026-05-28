<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Requests\StoreAsignacionAcademicaRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Requests\UpdateAsignacionAcademicaRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Services\AsignacionAcademicaService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class AsignacionAcademicaController extends Controller
{
    public function __construct(private readonly AsignacionAcademicaService $asignacionAcademicaService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->listarAsignaciones(),
            'Listado de asignaciones academicas obtenido correctamente.'
        ));
    }

    public function store(StoreAsignacionAcademicaRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->crearAsignacion(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Asignacion academica registrada correctamente.',
            201
        ));
    }

    public function catalogos(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->listarCatalogos(),
            'Catalogos de asignaciones obtenidos correctamente.'
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->obtenerDetalleAsignacion($id),
            'Detalle de asignacion academica obtenido correctamente.'
        ));
    }

    public function update(UpdateAsignacionAcademicaRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->actualizarAsignacion(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Asignacion academica actualizada correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->asignacionAcademicaService->cambiarEstadoAsignacion(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado de la asignacion academica actualizado correctamente.'
            );
        });
    }

    public function consultarHorarioDocente(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->consultarHorarioDocente($id),
            'Horario del docente obtenido correctamente.'
        ));
    }

    public function consultarHorarioPropioDocente(Request $request)
    {
        try {
            $this->authorizeDocente($request);

            return ApiResponse::success(
                $this->asignacionAcademicaService->consultarHorarioPropioDocente(
                    (int) $request->attributes->get('cup_usuario_id')
                ),
                'Mi horario docente obtenido correctamente.'
            );
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    public function consultarAsignacionGrupo(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->asignacionAcademicaService->consultarAsignacionGrupo($id),
            'Asignaciones del grupo obtenidas correctamente.'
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

    private function authorizeAdmin(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (! in_array('ADMINISTRADOR_ACADEMICO', $roles, true)) {
            throw new RuntimeException('No tiene permisos para gestionar asignaciones academicas.', 403);
        }
    }

    private function authorizeDocente(Request $request): void
    {
        $roles = $request->attributes->get('cup_roles', []);

        if (! in_array('DOCENTE', $roles, true)) {
            throw new RuntimeException('No tiene permisos para consultar su horario docente.', 403);
        }
    }
}
