import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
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

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Asignaciones academicas"
        description="Asignacion de docentes, aulas y bloques a los grupos CUP."
        actions={<Button onClick={() => openModal('create')}>Nueva asignacion</Button>}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      <Card className="card--padded stack-lg">
        <div className="stack-sm">
          <h2>Asignaciones registradas</h2>
          <p className="page-description">Los cruces de aula y docente se validan antes de llegar al trigger de base de datos.</p>
        </div>
        <AsignacionesTable
          asignaciones={asignaciones}
          onEdit={(row) => openModal('edit', row)}
          onToggleEstado={handleEstado}
          onVerHorarioDocente={handleVerHorarioDocente}
          onVerGrupo={handleVerGrupo}
        />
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
        <AsignacionForm
          asignacion={selectedAsignacion}
          catalogos={catalogos}
          onSubmit={handleSaveAsignacion}
          loading={saving}
        />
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
            <p className="page-description">Resumen de asignaciones activas e historicas del grupo.</p>
          </div>
          <AsignacionesTable
            asignaciones={detalleGrupo?.asignaciones || []}
            onEdit={() => {}}
            onToggleEstado={() => {}}
            onVerHorarioDocente={handleVerHorarioDocente}
            onVerGrupo={() => {}}
          />
        </Card>
      </Modal>
    </section>
  )
}
