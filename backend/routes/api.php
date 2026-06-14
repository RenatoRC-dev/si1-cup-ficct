<?php

use App\Http\Controllers\SystemStatusController;
use App\Modules\pkg_Seguridad_Control_Institucional\CU01_IniciarSesion\Controllers\AuthController;
use App\Modules\pkg_Seguridad_Control_Institucional\CU02_CerrarSesion\Controllers\LogoutController;
use App\Modules\pkg_Seguridad_Control_Institucional\CU03_GestionarUsuariosRoles\Controllers\UsuarioRolController;
use App\Modules\pkg_Seguridad_Control_Institucional\CU12_ConsultarBitacora\Controllers\BitacoraController;
use App\Modules\pkg_Configuracion_Academica_CUP\CU04_GestionarGestiones\Controllers\GestionController;
use App\Modules\pkg_Configuracion_Academica_CUP\CU05_GestionarCarrerasCupos\Controllers\CarreraCupoController;
use App\Modules\pkg_Configuracion_Academica_CUP\CU06_GestionarMaterias\Controllers\MateriaController;
use App\Modules\pkg_Configuracion_Academica_CUP\CatalogosLocalidades\Controllers\LocalidadController;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU07_GestionarDocentes\Controllers\DocenteController;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU08_GestionarAulasHorariosTurnos\Controllers\AulaHorarioController;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Controllers\PostulanteController;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU09_GestionarInscripcionRequisitosPago\Controllers\PaypalPagoController;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU10_GestionarGrupos\Controllers\GrupoController;
use App\Modules\pkg_Operacion_Planificacion_CUP\CU11_AsignarDocentesHorarios\Controllers\AsignacionAcademicaController;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU13_RegistrarEvaluacionesCalificaciones\Controllers\EvaluacionController;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU14_CalcularAprobacionCUP\Controllers\AprobacionController;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU15_GestionarAdmisionCupos\Controllers\AdmisionController;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU16_PublicarResultados\Controllers\PublicacionController;
use App\Modules\pkg_Evaluacion_Admision_Resultados_CUP\CU17_ConsultarEstadoAdmision\Controllers\ConsultaEstadoController;
use App\Modules\pkg_Reportes_Historial_CUP\CU18_GenerarReportes\Controllers\ReporteController;
use App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Controllers\ReporteVozController;
use App\Modules\pkg_Reportes_Historial_CUP\CU20_ConsultarHistorialGestiones\Controllers\HistorialGestionController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [SystemStatusController::class, 'health']);
Route::get('/db-check', [SystemStatusController::class, 'dbCheck']);

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/recuperar-password', [AuthController::class, 'recuperarPassword']);
Route::get('/postulantes/pre-registro/catalogos', [PostulanteController::class, 'catalogosPublicos']);
Route::post('/postulantes/pre-registro', [PostulanteController::class, 'preRegistro']);
Route::post('/consulta-estado-admision', [ConsultaEstadoController::class, 'consultar']);

Route::middleware('cup.auth')->group(function () {
    Route::post('/auth/logout', [LogoutController::class, 'logout']);
    Route::get('/perfil', [AuthController::class, 'obtenerPerfil']);
    Route::patch('/perfil/password', [AuthController::class, 'cambiarPassword']);
    Route::get('/roles', [UsuarioRolController::class, 'roles']);

    Route::get('/usuarios', [UsuarioRolController::class, 'index']);
    Route::post('/usuarios', [UsuarioRolController::class, 'store']);
    Route::get('/usuarios/{id}', [UsuarioRolController::class, 'show']);
    Route::put('/usuarios/{id}', [UsuarioRolController::class, 'update']);
    Route::patch('/usuarios/{id}/estado', [UsuarioRolController::class, 'cambiarEstado']);
    Route::patch('/usuarios/{id}/rol', [UsuarioRolController::class, 'asignarRol']);

    Route::get('/bitacora', [BitacoraController::class, 'index']);
    Route::get('/bitacora/{id}', [BitacoraController::class, 'show']);

    Route::get('/gestiones', [GestionController::class, 'index']);
    Route::post('/gestiones', [GestionController::class, 'store']);
    Route::get('/gestiones/{id}', [GestionController::class, 'show']);
    Route::put('/gestiones/{id}', [GestionController::class, 'update']);
    Route::patch('/gestiones/{id}/activar', [GestionController::class, 'activar']);
    Route::patch('/gestiones/{id}/cerrar', [GestionController::class, 'cerrar']);

    Route::get('/carreras', [CarreraCupoController::class, 'index']);
    Route::post('/carreras', [CarreraCupoController::class, 'store']);
    Route::get('/carreras/{id}', [CarreraCupoController::class, 'show']);
    Route::put('/carreras/{id}', [CarreraCupoController::class, 'update']);
    Route::patch('/carreras/{id}/estado', [CarreraCupoController::class, 'cambiarEstado']);
    Route::get('/gestiones/{gestionId}/cupos', [CarreraCupoController::class, 'consultarCupos']);
    Route::post('/gestiones/{gestionId}/cupos', [CarreraCupoController::class, 'guardarCupos']);

    Route::get('/materias', [MateriaController::class, 'index']);
    Route::post('/materias', [MateriaController::class, 'store']);
    Route::get('/materias/{id}', [MateriaController::class, 'show']);
    Route::put('/materias/{id}', [MateriaController::class, 'update']);
    Route::patch('/materias/{id}/estado', [MateriaController::class, 'cambiarEstado']);
    Route::get('/gestiones/{gestionId}/materias', [MateriaController::class, 'consultarMateriasGestion']);
    Route::post('/gestiones/{gestionId}/materias', [MateriaController::class, 'asignarGestion']);

    Route::get('/localidades', [LocalidadController::class, 'index']);
    Route::get('/localidades/catalogos', [LocalidadController::class, 'catalogos']);
    Route::post('/localidades', [LocalidadController::class, 'store']);
    Route::put('/localidades/{id}', [LocalidadController::class, 'update']);
    Route::patch('/localidades/{id}/estado', [LocalidadController::class, 'cambiarEstado']);

    Route::get('/docentes', [DocenteController::class, 'index']);
    Route::post('/docentes', [DocenteController::class, 'store']);
    Route::get('/docentes/catalogos', [DocenteController::class, 'catalogos']);
    Route::get('/docentes/{id}', [DocenteController::class, 'show']);
    Route::put('/docentes/{id}', [DocenteController::class, 'update']);
    Route::patch('/docentes/{id}/estado', [DocenteController::class, 'cambiarEstado']);
    Route::post('/docentes/{id}/perfil-academico', [DocenteController::class, 'guardarPerfilAcademico']);
    Route::post('/docentes/{id}/contratacion', [DocenteController::class, 'guardarContratacion']);

    Route::get('/aulas-horarios/disponibilidad', [AulaHorarioController::class, 'consultarDisponibilidad']);
    Route::get('/aulas-horarios', [AulaHorarioController::class, 'index']);

    Route::get('/aulas', [AulaHorarioController::class, 'aulas']);
    Route::post('/aulas', [AulaHorarioController::class, 'storeAula']);
    Route::put('/aulas/{id}', [AulaHorarioController::class, 'updateAula']);
    Route::patch('/aulas/{id}/estado', [AulaHorarioController::class, 'cambiarEstadoAula']);

    Route::get('/turnos', [AulaHorarioController::class, 'turnos']);
    Route::post('/turnos', [AulaHorarioController::class, 'storeTurno']);
    Route::patch('/turnos/{id}/estado', [AulaHorarioController::class, 'cambiarEstadoTurno']);

    Route::get('/bloques-horarios', [AulaHorarioController::class, 'bloques']);
    Route::post('/bloques-horarios', [AulaHorarioController::class, 'storeBloque']);
    Route::put('/bloques-horarios/{id}', [AulaHorarioController::class, 'updateBloque']);
    Route::patch('/bloques-horarios/{id}/estado', [AulaHorarioController::class, 'cambiarEstadoBloque']);

    Route::get('/postulantes', [PostulanteController::class, 'index']);
    Route::post('/postulantes', [PostulanteController::class, 'store']);
    Route::get('/postulantes/catalogos', [PostulanteController::class, 'catalogos']);
    Route::get('/postulantes/{id}', [PostulanteController::class, 'show']);
    Route::put('/postulantes/{id}', [PostulanteController::class, 'update']);
    Route::post('/postulantes/{id}/requisitos', [PostulanteController::class, 'guardarRequisitos']);
    Route::post('/postulantes/{id}/pago', [PostulanteController::class, 'registrarPago']);
    Route::patch('/postulantes/{id}/pago/confirmar', [PostulanteController::class, 'confirmarPago']);
    Route::post('/postulantes/{id}/habilitar', [PostulanteController::class, 'habilitarPostulante']);
    Route::post('/pagos/paypal/crear-orden', [PaypalPagoController::class, 'crearOrden']);
    Route::post('/pagos/paypal/capturar-orden', [PaypalPagoController::class, 'capturarOrden']);

    Route::get('/grupos', [GrupoController::class, 'index']);
    Route::post('/grupos', [GrupoController::class, 'store']);
    Route::get('/grupos/catalogos', [GrupoController::class, 'catalogos']);
    Route::get('/grupos/{id}', [GrupoController::class, 'show']);
    Route::put('/grupos/{id}', [GrupoController::class, 'update']);
    Route::patch('/grupos/{id}/estado', [GrupoController::class, 'cambiarEstado']);
    Route::post('/grupos/calcular', [GrupoController::class, 'calcularGrupos']);
    Route::post('/grupos/{id}/materias', [GrupoController::class, 'asignarMaterias']);
    Route::post('/grupos/{id}/postulantes', [GrupoController::class, 'asignarPostulantes']);
    Route::get('/grupos/{id}/postulantes', [GrupoController::class, 'consultarPostulantes']);

    Route::get('/asignaciones', [AsignacionAcademicaController::class, 'index']);
    Route::post('/asignaciones', [AsignacionAcademicaController::class, 'store']);
    Route::get('/asignaciones/catalogos', [AsignacionAcademicaController::class, 'catalogos']);
    Route::get('/asignaciones/{id}', [AsignacionAcademicaController::class, 'show']);
    Route::put('/asignaciones/{id}', [AsignacionAcademicaController::class, 'update']);
    Route::patch('/asignaciones/{id}/estado', [AsignacionAcademicaController::class, 'cambiarEstado']);
    Route::get('/grupos/{id}/asignaciones', [AsignacionAcademicaController::class, 'consultarAsignacionGrupo']);
    Route::get('/docentes/{id}/horario', [AsignacionAcademicaController::class, 'consultarHorarioDocente']);
    Route::get('/mi-horario-docente', [AsignacionAcademicaController::class, 'consultarHorarioPropioDocente']);

    Route::get('/evaluaciones', [EvaluacionController::class, 'index']);
    Route::get('/evaluaciones/catalogos', [EvaluacionController::class, 'listarCatalogos']);
    Route::post('/evaluaciones', [EvaluacionController::class, 'store']);
    Route::get('/evaluaciones/{id}', [EvaluacionController::class, 'show']);
    Route::put('/evaluaciones/{id}', [EvaluacionController::class, 'update']);
    Route::patch('/evaluaciones/{id}/estado', [EvaluacionController::class, 'cambiarEstado']);
    Route::get('/calificaciones', [EvaluacionController::class, 'consultarNotas']);
    Route::post('/calificaciones/lote', [EvaluacionController::class, 'guardarCalificaciones']);

    Route::get('/aprobacion', [AprobacionController::class, 'index']);
    Route::get('/aprobacion/gestiones/{gestionId}', [AprobacionController::class, 'show']);
    Route::post('/aprobacion/calcular', [AprobacionController::class, 'calcular']);
    Route::get('/aprobacion/gestiones/{gestionId}/resultados', [AprobacionController::class, 'show']);

    Route::get('/admision', [AdmisionController::class, 'index']);
    Route::get('/admision/gestiones/{gestionId}', [AdmisionController::class, 'show']);
    Route::post('/admision/asignar', [AdmisionController::class, 'asignar']);
    Route::get('/admision/gestiones/{gestionId}/resultados', [AdmisionController::class, 'resultados']);

    Route::get('/publicacion', [PublicacionController::class, 'index']);
    Route::get('/publicacion/gestiones/{gestionId}', [PublicacionController::class, 'show']);
    Route::post('/publicacion/publicar', [PublicacionController::class, 'publicar']);

    Route::get('/reportes/dashboard', [ReporteController::class, 'dashboard']);
    Route::get('/reportes/catalogos', [ReporteController::class, 'catalogos']);
    Route::get('/reportes/academico', [ReporteController::class, 'academico']);
    Route::get('/reportes/administrativo', [ReporteController::class, 'administrativo']);
    Route::post('/reportes/dinamico', [ReporteController::class, 'dinamico']);
    Route::post('/reportes/exportar', [ReporteController::class, 'exportar']);
    Route::post('/reportes/voz', [ReporteVozController::class, 'consultar']);

    Route::get('/historial/gestiones', [HistorialGestionController::class, 'index']);
    Route::get('/historial/gestiones/{gestionId}', [HistorialGestionController::class, 'show']);
    Route::post('/historial/comparar', [HistorialGestionController::class, 'comparar']);
});
