<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests\GuardarContratacionRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests\GuardarPerfilAcademicoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests\StoreDocenteRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Requests\UpdateDocenteRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Services\DocenteService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class DocenteController extends Controller
{
    public function __construct(private readonly DocenteService $docenteService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->listarDocentes(),
            'Listado de docentes obtenido correctamente.'
        ));
    }

    public function store(StoreDocenteRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->crearDocente(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Docente registrado correctamente.',
            201
        ));
    }

    public function catalogos(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->listarCatalogos(),
            'Catalogos de docentes obtenidos correctamente.'
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->obtenerDetalleDocente($id),
            'Detalle de docente obtenido correctamente.'
        ));
    }

    public function update(UpdateDocenteRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->actualizarDocente(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Docente actualizado correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->docenteService->cambiarEstadoDocente(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado del docente actualizado correctamente.'
            );
        });
    }

    public function guardarPerfilAcademico(GuardarPerfilAcademicoRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->guardarPerfilAcademico(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Perfil academico actualizado correctamente.'
        ));
    }

    public function guardarContratacion(GuardarContratacionRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->docenteService->guardarContratacion(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Docente contratado para la gestion correctamente.',
            201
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
            throw new RuntimeException('No tiene permisos para gestionar docentes.', 403);
        }
    }
}
