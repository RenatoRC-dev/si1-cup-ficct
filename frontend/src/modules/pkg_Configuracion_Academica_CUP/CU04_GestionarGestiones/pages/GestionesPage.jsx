import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import GestionForm from '../components/GestionForm'
import GestionesTable from '../components/GestionesTable'
import {
  activarGestionApi,
  cerrarGestionApi,
  createGestionApi,
  getGestionDetalleApi,
  getGestionesApi,
  updateGestionApi,
} from '../services/gestionesApi'

export default function GestionesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [gestiones, setGestiones] = useState([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalOpen, setModalOpen] = useState(false)
  const [detailOpen, setDetailOpen] = useState(false)
  const [selectedGestion, setSelectedGestion] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      const response = await getGestionesApi()
      setGestiones(response.data || [])
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canManage) {
      loadData()
    }
  }, [canManage])

  async function handleSubmit(form) {
    try {
      setSaving(true)
      setError('')

      if (selectedGestion) {
        await updateGestionApi(selectedGestion.id, form)
      } else {
        await createGestionApi(form)
      }

      setModalOpen(false)
      setSelectedGestion(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleShow(row) {
    try {
      setError('')
      const response = await getGestionDetalleApi(row.id)
      setSelectedGestion(response.data)
      setDetailOpen(true)
    } catch (detailError) {
      setError(detailError.message)
    }
  }

  async function handleEstado(action, row) {
    try {
      setError('')

      if (action === 'activar') {
        await activarGestionApi(row.id)
      } else {
        await cerrarGestionApi(row.id)
      }

      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar gestiones CUP.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Configuración académica CUP"
        title="Gestiones CUP"
        description="Registro, activación y cierre de periodos académicos del CUP."
        actions={(
          <Button
            onClick={() => {
              setSelectedGestion(null)
              setModalOpen(true)
            }}
          >
            Nueva gestión
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando gestiones...</p>
      ) : (
        <GestionesTable
          gestiones={gestiones}
          onShow={handleShow}
          onEdit={(row) => {
            setSelectedGestion(row)
            setModalOpen(true)
          }}
          onActivar={(row) => handleEstado('activar', row)}
          onCerrar={(row) => handleEstado('cerrar', row)}
        />
      )}

      <Modal
        open={modalOpen}
        title={selectedGestion ? 'Editar gestión' : 'Crear gestión'}
        size="lg"
        onClose={() => {
          setModalOpen(false)
          setSelectedGestion(null)
        }}
      >
        <GestionForm gestion={selectedGestion} onSubmit={handleSubmit} loading={saving} />
      </Modal>

      <Modal
        open={detailOpen}
        title="Detalle de gestión"
        onClose={() => {
          setDetailOpen(false)
          setSelectedGestion(null)
        }}
      >
        {selectedGestion && (
          <Card className="card--soft card--padded stack-md">
            <div className="actions">
              <Badge tone="info">{selectedGestion.codigo}</Badge>
              <Badge tone="neutral">{selectedGestion.estado}</Badge>
            </div>
            <div className="profile-row">
              <span>Nombre</span>
              <strong>{selectedGestion.nombre}</strong>
            </div>
            <div className="profile-row">
              <span>Periodo</span>
              <strong>{selectedGestion.fecha_inicio} a {selectedGestion.fecha_fin}</strong>
            </div>
            <div className="profile-row">
              <span>Capacidad máxima por grupo</span>
              <strong>{selectedGestion.capacidad_maxima_grupo}</strong>
            </div>
            <div className="profile-row">
              <span>Nota mínima de aprobación</span>
              <strong>{Number(selectedGestion.nota_minima_aprobacion).toFixed(2)}</strong>
            </div>
            <div className="profile-row">
              <span>Observación</span>
              <strong>{selectedGestion.observacion || '-'}</strong>
            </div>
          </Card>
        )}
      </Modal>
    </section>
  )
}
