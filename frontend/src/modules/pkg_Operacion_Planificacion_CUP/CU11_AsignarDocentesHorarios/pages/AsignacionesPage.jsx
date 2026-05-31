import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import AsignacionForm from '../components/AsignacionForm'
import AsignacionesTable from '../components/AsignacionesTable'
import HorarioDocentePanel from '../components/HorarioDocentePanel'
import {
  changeEstadoAsignacionApi,
  createAsignacionApi,
  getAsignacionDetalleApi,
  getAsignacionesApi,
  getAsignacionesCatalogosApi,
  getAsignacionesGrupoApi,
  getHorarioDocenteApi,
  getMiHorarioDocenteApi,
  updateAsignacionApi,
} from '../services/asignacionesApi'

export default function AsignacionesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [asignaciones, setAsignaciones] = useState([])
  const [catalogos, setCatalogos] = useState({
    grupos: [],
    docentes_gestion: [],
    aulas: [],
    bloques_horarios: [],
  })
  const [horario, setHorario] = useState(null)
  const [detalleGrupo, setDetalleGrupo] = useState(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalMode, setModalMode] = useState('')
  const [selectedAsignacion, setSelectedAsignacion] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const canViewOwn = roleNames.includes('DOCENTE')
  const resumen = useMemo(() => ({
    activas: asignaciones.filter((item) => item.estado === 'ACTIVO').length,
    docentes: new Set(asignaciones.map((item) => item.docente?.id).filter(Boolean)).size,
    grupos: new Set(asignaciones.map((item) => item.grupo?.id).filter(Boolean)).size,
  }), [asignaciones])

  async function loadAdminData() {
    const [asignacionesResponse, catalogosResponse] = await Promise.all([
      getAsignacionesApi(),
      getAsignacionesCatalogosApi(),
    ])

    setAsignaciones(asignacionesResponse.data || [])
    setCatalogos(catalogosResponse.data || {
      grupos: [],
      docentes_gestion: [],
      aulas: [],
      bloques_horarios: [],
    })
  }

  async function loadOwnSchedule() {
    const response = await getMiHorarioDocenteApi()
    setHorario(response.data || null)
  }

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      if (canManage) {
        await loadAdminData()
      } else if (canViewOwn) {
        await loadOwnSchedule()
      }
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canManage || canViewOwn) {
      loadData()
    }
  }, [canManage, canViewOwn])

  async function openModal(mode, asignacion = null) {
    try {
      setError('')
      setModalMode(mode)

      if (!asignacion) {
        setSelectedAsignacion(null)
        return
      }

      const response = await getAsignacionDetalleApi(asignacion.id)
      setSelectedAsignacion(response.data)
    } catch (detailError) {
      setError(detailError.message)
      setModalMode('')
    }
  }

  async function handleSaveAsignacion(form) {
    try {
      setSaving(true)
      setError('')

      if (modalMode === 'edit' && selectedAsignacion) {
        await updateAsignacionApi(selectedAsignacion.id, form)
      } else {
        await createAsignacionApi(form)
      }

      setModalMode('')
      setSelectedAsignacion(null)
      await loadAdminData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleEstado(row) {
    try {
      setError('')
      await changeEstadoAsignacionApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadAdminData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleVerHorarioDocente(row) {
    try {
      setError('')
      const response = await getHorarioDocenteApi(row.docente.id)
      setHorario(response.data)
      setModalMode('horario')
    } catch (scheduleError) {
      setError(scheduleError.message)
    }
  }

  async function handleVerGrupo(row) {
    try {
      setError('')
      const response = await getAsignacionesGrupoApi(row.grupo.id)
      setDetalleGrupo(response.data)
      setModalMode('grupo')
    } catch (groupError) {
      setError(groupError.message)
    }
  }

  if (!canManage && !canViewOwn) {
    return <p className="feedback feedback--error">No tiene permisos para consultar asignaciones academicas.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando asignaciones academicas...</p>
  }

  if (canViewOwn && !canManage) {
    return (
      <section className="stack-lg">
        <PageHeader
          eyebrow="Operacion y planificacion CUP"
          title="Mi horario docente"
          description="Consulta personal de asignaciones academicas activas."
        />
        {error && <p className="feedback feedback--error">{error}</p>}
        <HorarioDocentePanel horario={horario} />
      </section>
    )
  }

  const catalogosDisponibles = (
    catalogos.grupos.length
    && catalogos.docentes_gestion.length
    && catalogos.aulas.length
    && catalogos.bloques_horarios.length
  )

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Asignaciones academicas"
        description="Relacione grupo, materia, docente, aula y bloque horario para organizar el desarrollo del CUP."
        actions={<Button onClick={() => openModal('create')}>Nueva asignacion</Button>}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      <div className="summary-grid">
        <Card className="card--padded summary-card stack-sm">
          <span className="summary-card__label">Asignaciones activas</span>
          <strong>{resumen.activas}</strong>
        </Card>
        <Card className="card--padded summary-card stack-sm">
          <span className="summary-card__label">Docentes con horario</span>
          <strong>{resumen.docentes}</strong>
        </Card>
        <Card className="card--padded summary-card stack-sm">
          <span className="summary-card__label">Grupos atendidos</span>
          <strong>{resumen.grupos}</strong>
        </Card>
      </div>

      <Card className="card--padded stack-lg">
        <div className="stack-sm">
          <h2>Asignaciones registradas</h2>
          <p className="page-description">
            Primero registre docentes contratados, aulas y bloques horarios activos.
          </p>
        </div>

        {asignaciones.length ? (
          <AsignacionesTable
            asignaciones={asignaciones}
            onEdit={(row) => openModal('edit', row)}
            onToggleEstado={handleEstado}
            onVerHorarioDocente={handleVerHorarioDocente}
            onVerGrupo={handleVerGrupo}
          />
        ) : (
          <EmptyState
            title="No existen asignaciones academicas registradas."
            description="Primero registre docentes contratados, aulas y bloques horarios activos."
          />
        )}
      </Card>

      <Modal
        open={modalMode === 'create' || modalMode === 'edit'}
        title={modalMode === 'edit' ? 'Editar asignacion academica' : 'Registrar asignacion academica'}
        onClose={() => {
          setModalMode('')
          setSelectedAsignacion(null)
        }}
        size="lg"
      >
        {catalogosDisponibles ? (
          <AsignacionForm
            asignacion={selectedAsignacion}
            catalogos={catalogos}
            onSubmit={handleSaveAsignacion}
            loading={saving}
          />
        ) : (
          <EmptyState
            title="Aun faltan catalogos para programar asignaciones."
            description="Primero registre docentes contratados, aulas y bloques horarios activos."
          />
        )}
      </Modal>

      <Modal
        open={modalMode === 'horario' && Boolean(horario)}
        title="Horario docente"
        onClose={() => {
          setModalMode('')
          setHorario(null)
        }}
        size="lg"
      >
        <HorarioDocentePanel horario={horario} />
      </Modal>

      <Modal
        open={modalMode === 'grupo' && Boolean(detalleGrupo)}
        title="Asignaciones del grupo"
        onClose={() => {
          setModalMode('')
          setDetalleGrupo(null)
        }}
        size="lg"
      >
        <Card className="card--soft card--padded stack-lg">
          <div className="stack-sm">
            <h3>{detalleGrupo?.grupo?.codigo} - {detalleGrupo?.grupo?.nombre}</h3>
            <p className="page-description">Resumen de las asignaciones registradas para este grupo.</p>
          </div>

          {(detalleGrupo?.asignaciones || []).length ? (
            <AsignacionesTable
              asignaciones={detalleGrupo?.asignaciones || []}
              onEdit={() => {}}
              onToggleEstado={() => {}}
              onVerHorarioDocente={handleVerHorarioDocente}
              onVerGrupo={() => {}}
              allowEdit={false}
              allowEstado={false}
              allowGrupo={false}
            />
          ) : (
            <EmptyState
              title="No existen asignaciones para este grupo."
              description="Registre docente, aula y bloque horario para completar la planificacion."
            />
          )}
        </Card>
      </Modal>
    </section>
  )
}
