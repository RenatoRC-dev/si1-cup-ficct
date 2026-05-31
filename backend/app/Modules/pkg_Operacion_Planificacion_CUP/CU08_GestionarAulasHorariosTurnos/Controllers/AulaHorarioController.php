<?php

namespace App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests\StoreAulaRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests\StoreBloqueHorarioRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests\StoreTurnoRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests\UpdateAulaRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Requests\UpdateBloqueHorarioRequest;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Services\AulaHorarioService;
use App\Support\Responses\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class AulaHorarioController extends Controller
{
    public function __construct(private readonly AulaHorarioService $aulaHorarioService)
    {
    }

    public function index(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->listarRecursos(),
            'Recursos operativos obtenidos correctamente.'
        ));
    }

    public function aulas(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->listarAulas(),
            'Listado de aulas obtenido correctamente.'
        ));
    }

    public function storeAula(StoreAulaRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->registrarAula(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Aula registrada correctamente.',
            201
        ));
    }

    public function updateAula(UpdateAulaRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->actualizarAula(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Aula actualizada correctamente.'
        ));
    }

    public function cambiarEstadoAula(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->aulaHorarioService->cambiarEstadoAula(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado del aula actualizado correctamente.'
            );
        });
    }

    public function turnos(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->listarTurnos(),
            'Listado de turnos obtenido correctamente.'
        ));
    }

    public function storeTurno(StoreTurnoRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->registrarTurno(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Turno registrado correctamente.',
            201
        ));
    }

    public function cambiarEstadoTurno(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->aulaHorarioService->cambiarEstadoTurno(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado del turno actualizado correctamente.'
            );
        });
    }

    public function bloques(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->listarBloques(),
            'Listado de bloques horarios obtenido correctamente.'
        ));
    }

    public function storeBloque(StoreBloqueHorarioRequest $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->registrarBloque(
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Bloque horario registrado correctamente.',
            201
        ));
    }

    public function updateBloque(UpdateBloqueHorarioRequest $request, int $id)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->actualizarBloque(
                $id,
                $request->validated(),
                (int) $request->attributes->get('cup_usuario_id'),
                $request->ip()
            ),
            'Bloque horario actualizado correctamente.'
        ));
    }

    public function cambiarEstadoBloque(Request $request, int $id)
    {
        return $this->executeForAdmin($request, function () use ($request, $id) {
            $payload = $request->validate([
                'estado' => ['required', 'string'],
            ]);

            return ApiResponse::success(
                $this->aulaHorarioService->cambiarEstadoBloque(
                    $id,
                    $payload['estado'],
                    (int) $request->attributes->get('cup_usuario_id'),
                    $request->ip()
                ),
                'Estado del bloque horario actualizado correctamente.'
            );
        });
    }

    public function consultarDisponibilidad(Request $request)
    {
        return $this->executeForAdmin($request, fn () => ApiResponse::success(
            $this->aulaHorarioService->consultarDisponibilidad(),
            'Disponibilidad base obtenida correctamente.'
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
            throw new RuntimeException('No tiene permisos para gestionar aulas, horarios y turnos.', 403);
        }
    }
}
