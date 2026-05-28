<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests\AsignarMateriasGrupoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests\AsignarPostulantesGrupoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests\StoreGrupoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Requests\UpdateGrupoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Services\GrupoService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class GrupoController extends Controller
{
    public function __construct(private readonly GrupoService $grupoService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->listarGrupos(),
            'Listado de grupos obtenido correctamente.'
        ));
    }

    public function store(StoreGrupoRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->crearGrupo(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Grupo registrado correctamente.',
            201
        ));
    }

    public function catalogos(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->listarCatalogos(),
            'Catalogos de grupos obtenidos correctamente.'
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->obtenerDetalleGrupo($id),
            'Detalle de grupo obtenido correctamente.'
        ));
    }

    public function update(UpdateGrupoRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->actualizarGrupo(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Grupo actualizado correctamente.'
        ));
    }

    public function cambiarEstado(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->grupoService->cambiarEstadoGrupo(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado del grupo actualizado correctamente.'
            );
        });
    }

    public function calcularGrupos(Request $request)
    {
        return $this->executeForAdmin($request, function () use ($request) {
            $payload = $request->validate([
                'gestion_id' => ['required', 'integer'],
                'cantidad_postulantes' => ['nullable', 'integer', 'min:0'],
                'capacidad_maxima' => ['nullable', 'integer', 'min:1', 'max:70'],
            ]);

            return ApiResponse::success(
                $this->grupoService->calcularCantidadGrupos($payload),
                'Calculo de grupos realizado correctamente.'
            );
        });
    }

    public function asignarMaterias(AsignarMateriasGrupoRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->asignarMateriasGrupo(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Materias del grupo actualizadas correctamente.'
        ));
    }

    public function asignarPostulantes(AsignarPostulantesGrupoRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->asignarPostulantesGrupo(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Postulantes del grupo actualizados correctamente.'
        ));
    }

    public function consultarPostulantes(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->grupoService->consultarPostulantesGrupo($id),
            'Postulantes del grupo obtenidos correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar grupos CUP.', 403);
        }
    }
}
