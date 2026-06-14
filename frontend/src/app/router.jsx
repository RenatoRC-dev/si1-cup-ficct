import { useEffect, useState } from 'react'
import { useAuth } from './AppProviders'
import DashboardLayout from '../shared/layout/DashboardLayout'
import CarrerasCuposPage from '../modules/pkg_Configuracion_Academica_CUP/CU05_GestionarCarrerasCupos/pages/CarrerasCuposPage'
import GestionesPage from '../modules/pkg_Configuracion_Academica_CUP/CU04_GestionarGestiones/pages/GestionesPage'
import MateriasPage from '../modules/pkg_Configuracion_Academica_CUP/CU06_GestionarMaterias/pages/MateriasPage'
import LocalidadesPage from '../modules/pkg_Configuracion_Academica_CUP/CatalogosLocalidades/pages/LocalidadesPage'
import AulasHorariosPage from '../modules/pkg_Operacion_Planificacion_CUP/CU08_GestionarAulasHorariosTurnos/pages/AulasHorariosPage'
import DocentesPage from '../modules/pkg_Operacion_Planificacion_CUP/CU07_GestionarDocentes/pages/DocentesPage'
import GruposPage from '../modules/pkg_Operacion_Planificacion_CUP/CU10_GestionarGrupos/pages/GruposPage'
import AsignacionesPage from '../modules/pkg_Operacion_Planificacion_CUP/CU11_AsignarDocentesHorarios/pages/AsignacionesPage'
import InscripcionPostulantesPage from '../modules/pkg_Operacion_Planificacion_CUP/CU09_GestionarInscripcionRequisitosPago/pages/InscripcionPostulantesPage'
import PreRegistroPostulantePage from '../modules/pkg_Operacion_Planificacion_CUP/CU09_GestionarInscripcionRequisitosPago/pages/PreRegistroPostulantePage'
import EvaluacionesNotasPage from '../modules/pkg_Evaluacion_Admision_Resultados_CUP/CU13_RegistrarEvaluacionesCalificaciones/pages/EvaluacionesNotasPage'
import AprobacionPage from '../modules/pkg_Evaluacion_Admision_Resultados_CUP/CU14_CalcularAprobacionCUP/pages/AprobacionPage'
import AdmisionPage from '../modules/pkg_Evaluacion_Admision_Resultados_CUP/CU15_GestionarAdmisionCupos/pages/AdmisionPage'
import PublicacionResultadosPage from '../modules/pkg_Evaluacion_Admision_Resultados_CUP/CU16_PublicarResultados/pages/PublicacionResultadosPage'
import ConsultaEstadoPage from '../modules/pkg_Evaluacion_Admision_Resultados_CUP/CU17_ConsultarEstadoAdmision/pages/ConsultaEstadoPage'
import ReportesPage from '../modules/pkg_Reportes_Historial_CUP/CU18_GenerarReportes/pages/ReportesPage'
import ReportesVozPage from '../modules/pkg_Reportes_Historial_CUP/CU19_ConsultarReportesVoz/pages/ReportesVozPage'
import HistorialGestionesPage from '../modules/pkg_Reportes_Historial_CUP/CU20_ConsultarHistorialGestiones/pages/HistorialGestionesPage'
import LoginPage from '../modules/pkg_Seguridad_Control_Institucional/CU01_IniciarSesion/pages/LoginPage'
import ProfilePage from '../modules/pkg_Seguridad_Control_Institucional/CU01_IniciarSesion/pages/ProfilePage'
import UsuariosRolesPage from '../modules/pkg_Seguridad_Control_Institucional/CU03_GestionarUsuariosRoles/pages/UsuariosRolesPage'
import BitacoraPage from '../modules/pkg_Seguridad_Control_Institucional/CU12_ConsultarBitacora/pages/BitacoraPage'
import Badge from '../shared/components/Badge'
import Card from '../shared/components/Card'

export function navigate(path) {
  window.history.pushState({}, '', path)
  window.dispatchEvent(new Event('cup:navigate'))
}

function RouteRedirect({ to }) {
  useEffect(() => {
    navigate(to)
  }, [to])

  return null
}

function DashboardHome() {
  const { persona, roles, usuario } = useAuth()

  return (
    <section className="stack-lg">
      <div className="grid-two">
        <Card className="stack-md card--padded">
          <p className="eyebrow">Bienvenido</p>
          <h2>
            {persona?.nombres || 'Usuario'} {persona?.apellido_paterno || ''}
          </h2>
          <p>
            Este panel concentra la gestion academica del CUP, los catalogos institucionales
            y el seguimiento operativo del proceso de admision.
          </p>
          {usuario?.debe_cambiar_password && (
            <div className="notice notice--warning">
              Tiene una contrasena temporal o pendiente de cambio. Ingrese a su perfil y actualicela.
            </div>
          )}
        </Card>
        <Card className="stack-md card--padded">
          <p className="eyebrow">Roles activos</p>
          <div className="badge-list">
            {roles.map((role) => (
              <Badge key={role.id} tone="info">{role.nombre}</Badge>
            ))}
          </div>
        </Card>
      </div>
    </section>
  )
}

export default function AppRouter() {
  const { isAuthenticated } = useAuth()
  const [currentPath, setCurrentPath] = useState(window.location.pathname)

  useEffect(() => {
    const syncPath = () => setCurrentPath(window.location.pathname)
    const handleSessionExpired = () => setCurrentPath('/login')

    window.addEventListener('popstate', syncPath)
    window.addEventListener('cup:navigate', syncPath)
    window.addEventListener('cup:session-expired', handleSessionExpired)

    return () => {
      window.removeEventListener('popstate', syncPath)
      window.removeEventListener('cup:navigate', syncPath)
      window.removeEventListener('cup:session-expired', handleSessionExpired)
    }
  }, [])

  if (currentPath === '/preinscripcion') {
    return <PreRegistroPostulantePage />
  }

  if (currentPath === '/consulta-estado') {
    return <ConsultaEstadoPage />
  }

  if (currentPath === '/login') {
    if (isAuthenticated) {
      return <RouteRedirect to="/dashboard" />
    }

    return <LoginPage />
  }

  if (!isAuthenticated) {
    return <RouteRedirect to="/login" />
  }

  if (currentPath === '/') {
    return <RouteRedirect to="/dashboard" />
  }

  const routes = {
    '/dashboard': {
      title: 'Panel principal',
      component: <DashboardHome />,
    },
    '/usuarios': {
      title: 'Usuarios y roles',
      component: <UsuariosRolesPage />,
    },
    '/bitacora': {
      title: 'Bitacora',
      component: <BitacoraPage />,
    },
    '/perfil': {
      title: 'Perfil',
      component: <ProfilePage />,
    },
    '/gestiones': {
      title: 'Gestiones CUP',
      component: <GestionesPage />,
    },
    '/carreras-cupos': {
      title: 'Carreras y cupos',
      component: <CarrerasCuposPage />,
    },
    '/materias': {
      title: 'Materias CUP',
      component: <MateriasPage />,
    },
    '/localidades': {
      title: 'Localidades y clasificacion',
      component: <LocalidadesPage />,
    },
    '/docentes': {
      title: 'Docentes',
      component: <DocentesPage />,
    },
    '/aulas-horarios': {
      title: 'Aulas, horarios y turnos',
      component: <AulasHorariosPage />,
    },
    '/postulantes': {
      title: 'Inscripcion, requisitos y pago',
      component: <InscripcionPostulantesPage />,
    },
    '/grupos': {
      title: 'Grupos CUP',
      component: <GruposPage />,
    },
    '/asignaciones': {
      title: 'Asignaciones academicas',
      component: <AsignacionesPage />,
    },
    '/evaluaciones-notas': {
      title: 'Evaluaciones y notas',
      component: <EvaluacionesNotasPage />,
    },
    '/aprobacion-cup': {
      title: 'Aprobacion CUP',
      component: <AprobacionPage />,
    },
    '/admision-cupos': {
      title: 'Admision por cupos',
      component: <AdmisionPage />,
    },
    '/publicacion-resultados': {
      title: 'Publicacion de resultados',
      component: <PublicacionResultadosPage />,
    },
    '/reportes': {
      title: 'Reportes',
      component: <ReportesPage />,
    },
    '/reportes-voz': {
      title: 'Reportes por voz',
      component: <ReportesVozPage />,
    },
    '/historial-cup': {
      title: 'Historial CUP',
      component: <HistorialGestionesPage />,
    },
  }

  const currentRoute = routes[currentPath] || routes['/dashboard']

  return (
    <DashboardLayout title={currentRoute.title} currentPath={currentPath}>
      {currentRoute.component}
    </DashboardLayout>
  )
}
