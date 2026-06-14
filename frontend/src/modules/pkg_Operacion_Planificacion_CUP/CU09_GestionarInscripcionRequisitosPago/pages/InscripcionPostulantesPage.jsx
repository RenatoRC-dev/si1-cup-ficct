import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import Table from '../../../../shared/components/Table'
import { getEstadoTone } from '../../../../shared/utils/formatters'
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
  const gestionesPorId = useMemo(
    () => new Map((catalogos.gestiones || []).map((item) => [item.id, item])),
    [catalogos.gestiones],
  )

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

      if (!postulante) {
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

  async function handleConfirmPago(form) {
    try {
      setSaving(true)
      setError('')
      await confirmPagoPostulanteApi(selectedPostulante.id, form)
      const response = await getPostulanteDetalleApi(selectedPostulante.id)
      setSelectedPostulante(response.data)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handlePaypalConfirmado() {
    try {
      setSaving(true)
      setError('')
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

  const requisitosRows = useMemo(
    () => (catalogos.requisitos || []).map((item) => ({
      ...item,
      gestion: gestionesPorId.get(item.gestion_id) || null,
    })),
    [catalogos.requisitos, gestionesPorId],
  )

  const requisitosColumns = [
    { key: 'nombre', label: 'Nombre' },
    {
      key: 'gestion',
      label: 'Gestion',
      render: (row) => row.gestion?.codigo || '-',
    },
    {
      key: 'obligatorio',
      label: 'Obligatorio',
      render: (row) => <Badge tone={row.obligatorio ? 'warning' : 'info'}>{row.obligatorio ? 'Si' : 'No'}</Badge>,
    },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    {
      key: 'accion',
      label: 'Accion',
      render: () => <span className="page-description">Validacion documental</span>,
    },
  ]

  const pasarelasColumns = [
    { key: 'nombre', label: 'Nombre' },
    { key: 'proveedor', label: 'Proveedor' },
    { key: 'ambiente', label: 'Ambiente' },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
  ]

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar postulantes.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Inscripcion, requisitos y pago"
        description="Los requisitos y pasarelas permiten consolidar la inscripcion despues de que el postulante presenta sus documentos fisicos."
        actions={<Button onClick={() => openModal('create')}>Nuevo postulante</Button>}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando postulantes...</p>
      ) : (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Postulantes habilitados</span>
              <strong>{resumen.habilitados}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Postulantes pendientes</span>
              <strong>{resumen.pendientes}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Pagos confirmados</span>
              <strong>{resumen.pagosConfirmados}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Postulantes</h2>
              <p className="page-description">
                Desde aqui puede registrar datos, revisar documentos, confirmar pagos y habilitar al postulante para el CUP.
              </p>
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
              <h2>Requisitos</h2>
              <p className="page-description">
                Cada requisito se utiliza para revisar el expediente del postulante dentro de la gestion correspondiente.
              </p>
            </div>

            {requisitosRows.length ? (
              <Table
                columns={requisitosColumns}
                rows={requisitosRows}
                emptyMessage="No existen requisitos disponibles."
              />
            ) : (
              <EmptyState
                title="No existen requisitos disponibles."
                description="Registre los requisitos de cada gestion antes de consolidar la inscripcion."
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Pasarelas de pago</h2>
              <p className="page-description">
                Estas opciones permiten registrar y verificar los pagos usados durante el proceso de inscripcion.
              </p>
            </div>

            {(catalogos.pasarelas || []).length ? (
              <Table
                columns={pasarelasColumns}
                rows={catalogos.pasarelas}
                emptyMessage="No existen pasarelas de pago disponibles."
              />
            ) : (
              <EmptyState
                title="No existen pasarelas de pago disponibles."
                description="Registre al menos una pasarela activa para comenzar el control de pagos."
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Preinscripcion publica</h2>
              <p className="page-description">
                La preinscripcion publica se realiza fuera del panel administrativo y deja al postulante en estado pendiente.
              </p>
            </div>
            <div className="selection-summary">
              <div className="selection-summary__meta">
                <Badge tone="info">Sin inicio de sesion</Badge>
                <Badge tone="warning">Codigo no generado</Badge>
              </div>
              <span className="page-description">
                El codigo de registro se asigna cuando documentos y pago ya fueron revisados por la administracion.
              </span>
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
          onPaypalSuccess={handlePaypalConfirmado}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
