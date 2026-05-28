<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\ConfirmarPagoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\GuardarRequisitosRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\HabilitarPostulanteRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\PreRegistroPostulanteRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\RegistrarPagoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\StorePostulanteRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Requests\UpdatePostulanteRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Services\PostulanteService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class PostulanteController extends Controller
{
    public function __construct(private readonly PostulanteService $postulanteService)
    {
    }

    public function catalogosPublicos()
    {
        try {
            return ApiResponse::success(
                $this->postulanteService->listarCatalogosPublicos(),
                'Catalogos publicos de preinscripcion obtenidos correctamente.'
            );
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    public function preRegistro(PreRegistroPostulanteRequest $request)
    {
        try {
            return ApiResponse::success(
                $this->postulanteService->preRegistrarPostulante(
                    $request->validated(),
                    $request->ip()
                ),
                'Preinscripcion registrada correctamente. Debe presentar sus documentos fisicos para consolidar su inscripcion.',
                201
            );
        } catch (Throwable $exception) {
            $status = $exception->getCode();
            $status = $status >= 400 && $status <= 599 ? $status : 500;

            return ApiResponse::error($exception->getMessage(), null, $status);
        }
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->listarPostulantes(),
            'Listado de postulantes obtenido correctamente.'
        ));
    }

    public function store(StorePostulanteRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->registrarPostulante(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Postulante registrado correctamente.',
            201
        ));
    }

    public function catalogos(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->listarCatalogos(),
            'Catalogos de postulantes obtenidos correctamente.'
        ));
    }

    public function show(Request $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->obtenerDetallePostulante($id),
            'Detalle de postulante obtenido correctamente.'
        ));
    }

    public function update(UpdatePostulanteRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->actualizarPostulante(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Postulante actualizado correctamente.'
        ));
    }

    public function guardarRequisitos(GuardarRequisitosRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->guardarRequisitos(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Requisitos del postulante actualizados correctamente.'
        ));
    }

    public function registrarPago(RegistrarPagoRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->registrarPago(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Pago registrado correctamente.',
            201
        ));
    }

    public function confirmarPago(ConfirmarPagoRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->confirmarPago(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Pago confirmado correctamente.'
        ));
    }

    public function habilitarPostulante(HabilitarPostulanteRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->postulanteService->habilitarPostulante(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Postulante habilitado correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar postulantes.', 403);
        }
    }
}
