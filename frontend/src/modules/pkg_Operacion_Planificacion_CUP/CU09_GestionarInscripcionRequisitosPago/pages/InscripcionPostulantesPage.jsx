import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import PagoPanel from '../components/PagoPanel'
import PostulanteForm from '../components/PostulanteForm'
import PostulantesTable from '../components/PostulantesTable'
import RequisitosPanel from '../components/RequisitosPanel'
import {
  confirmPagoPostulanteApi,
  createPostulanteApi,
  getPostulanteDetalleApi,
  getPostulantesApi,
  getPostulantesCatalogosApi,
  habilitarPostulanteApi,
  registerPagoPostulanteApi,
  saveRequisitosPostulanteApi,
  updatePostulanteApi,
} from '../services/postulantesApi'

export default function InscripcionPostulantesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [postulantes, setPostulantes] = useState([])
  const [catalogos, setCatalogos] = useState({
    gestiones: [],
    carreras: [],
    ciudades: [],
    requisitos: [],
    pasarelas: [],
  })
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalMode, setModalMode] = useState('')
  const [selectedPostulante, setSelectedPostulante] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      const [postulantesResponse, catalogosResponse] = await Promise.all([
        getPostulantesApi(),
        getPostulantesCatalogosApi(),
      ])

      setPostulantes(postulantesResponse.data || [])
      setCatalogos(catalogosResponse.data || {
        gestiones: [],
        carreras: [],
        ciudades: [],
        requisitos: [],
        pasarelas: [],
      })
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

  async function openModal(mode, postulante = null) {
    try {
      setError('')
      setModalMode(mode)

      if (! postulante) {
        setSelectedPostulante(null)
        return
      }

      const response = await getPostulanteDetalleApi(postulante.id)
      setSelectedPostulante(response.data)
    } catch (detailError) {
      setError(detailError.message)
      setModalMode('')
    }
  }

  async function handleSavePostulante(form) {
    try {
      setSaving(true)
      setError('')

      if (modalMode === 'edit' && selectedPostulante) {
        await updatePostulanteApi(selectedPostulante.id, form)
      } else {
        await createPostulanteApi(form)
      }

      setModalMode('')
      setSelectedPostulante(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleSaveRequisitos(form) {
    try {
      setSaving(true)
      setError('')
      await saveRequisitosPostulanteApi(selectedPostulante.id, form)
      setModalMode('')
      setSelectedPostulante(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleSavePago(form) {
    try {
      setSaving(true)
      setError('')
      await registerPagoPostulanteApi(selectedPostulante.id, form)
      const response = await getPostulanteDetalleApi(selectedPostulante.id)
      setSelectedPostulante(response.data)
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleConfirmPago(payload) {
    try {
      setSaving(true)
      setError('')
      await confirmPagoPostulanteApi(selectedPostulante.id, payload)
      const response = await getPostulanteDetalleApi(selectedPostulante.id)
      setSelectedPostulante(response.data)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleHabilitar(postulante) {
    try {
      setError('')
      await habilitarPostulanteApi(postulante.id)
      await loadData()
    } catch (habilitarError) {
      setError(habilitarError.message)
    }
  }

  const resumen = useMemo(() => ({
    habilitados: postulantes.filter((item) => item.estado === 'HABILITADO').length,
    pendientes: postulantes.filter((item) => item.estado === 'PENDIENTE').length,
    pagosConfirmados: postulantes.filter((item) => item.tiene_pago_confirmado).length,
  }), [postulantes])

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar postulantes.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Inscripcion, requisitos y pago"
        description="Registro del postulante, validacion documental y confirmacion de pago antes de habilitar."
        actions={<Button onClick={() => openModal('create')}>Nuevo postulante</Button>}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando postulantes...</p>
      ) : (
        <>
          <div className="grid-three">
            <Card className="card--padded stack-sm">
              <h2>Habilitados</h2>
              <strong>{resumen.habilitados}</strong>
            </Card>
            <Card className="card--padded stack-sm">
              <h2>Pendientes</h2>
              <strong>{resumen.pendientes}</strong>
            </Card>
            <Card className="card--padded stack-sm">
              <h2>Con pago confirmado</h2>
              <strong>{resumen.pagosConfirmados}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Postulantes registrados</h2>
              <p className="page-description">La habilitacion solo se ejecuta cuando requisitos y pago ya pasaron sus validaciones.</p>
            </div>
            <PostulantesTable
              postulantes={postulantes}
              onEdit={(row) => openModal('edit', row)}
              onRequisitos={(row) => openModal('requisitos', row)}
              onPago={(row) => openModal('pago', row)}
              onHabilitar={handleHabilitar}
            />
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Catalogos base</h2>
              <p className="page-description">Se cargan desde backend para evitar opciones fuera de gestion.</p>
            </div>
            <div className="grid-three">
              <div className="stack-sm">
                <strong>Gestiones</strong>
                <div className="badge-list">
                  {catalogos.gestiones.map((item) => <Badge key={item.id} tone="info">{item.codigo}</Badge>)}
                </div>
              </div>
              <div className="stack-sm">
                <strong>Requisitos activos</strong>
                <div className="badge-list">
                  {catalogos.requisitos.map((item) => <Badge key={item.id} tone="info">{item.nombre}</Badge>)}
                </div>
              </div>
              <div className="stack-sm">
                <strong>Pasarelas</strong>
                <div className="badge-list">
                  {catalogos.pasarelas.map((item) => <Badge key={item.id} tone="info">{item.nombre}</Badge>)}
                </div>
              </div>
            </div>
          </Card>
        </>
      )}

      <Modal
        open={modalMode === 'create' || modalMode === 'edit'}
        title={modalMode === 'edit' ? 'Editar postulante' : 'Registrar postulante'}
        onClose={() => {
          setModalMode('')
          setSelectedPostulante(null)
        }}
        size="lg"
      >
        <PostulanteForm
          postulante={selectedPostulante}
          catalogos={catalogos}
          onSubmit={handleSavePostulante}
          loading={saving}
        />
      </Modal>

      <Modal
        open={modalMode === 'requisitos' && Boolean(selectedPostulante)}
        title="Requisitos del postulante"
        onClose={() => {
          setModalMode('')
          setSelectedPostulante(null)
        }}
        size="lg"
      >
        <RequisitosPanel
          postulante={selectedPostulante}
          requisitos={catalogos.requisitos}
          onSubmit={handleSaveRequisitos}
          loading={saving}
        />
      </Modal>

      <Modal
        open={modalMode === 'pago' && Boolean(selectedPostulante)}
        title="Pago del postulante"
        onClose={() => {
          setModalMode('')
          setSelectedPostulante(null)
        }}
        size="lg"
      >
        <PagoPanel
          postulante={selectedPostulante}
          pasarelas={catalogos.pasarelas}
          onRegistrar={handleSavePago}
          onConfirmar={handleConfirmPago}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
