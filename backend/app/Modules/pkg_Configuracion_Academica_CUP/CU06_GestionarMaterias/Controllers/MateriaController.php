<?php

namespace App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Requests\StoreMateriaRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Requests\UpdateMateriaRequest;
use App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Services\MateriaService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class MateriaController extends Controller
{
    public function __construct(private readonly MateriaService $materiaService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->materiaService->listarMaterias(),
            'Listado de materias obtenido correctamente.'
        ));
    }

    public function store(StoreMateriaRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->materiaService->crearMateria(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Materia creada correctamente.',
            201
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->materiaService->obtenerDetalleMateria($id),
            'Detalle de materia obtenido correctamente.'
        ));
    }

    public function update(UpdateMateriaRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->materiaService->actualizarMateria(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Materia actualizada correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->materiaService->cambiarEstadoMateria(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado de materia actualizado correctamente.'
            );
        });
    }

    public function asignarGestion(Request $request, int $gestionId)
    {
        return $this->executeForAdmin($request, function () use ($request, $gestionId) {
            $payload = $request->validate([
                'materia_id' => ['required', 'integer', 'exists:MATERIA,id'],
            ]);

            return ApiResponse::success(
                $this->materiaService->asignarMateriaGestion(
                    $gestionId,
                    $payload,
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Materia asignada a la gestión correctamente.'
            );
        });
    }

    public function consultarMateriasGestion(Request $request, int $gestionId)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->materiaService->consultarMateriasGestion($gestionId),
            'Materias de la gestión obtenidas correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar materias CUP.', 403);
        }
    }
}
