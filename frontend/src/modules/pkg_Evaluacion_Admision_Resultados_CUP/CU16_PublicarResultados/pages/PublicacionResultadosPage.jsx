import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import Table from '../../../../shared/components/Table'
import {
  getPublicacionDetalleApi,
  getPublicacionGestionesApi,
  publicarResultadosApi,
} from '../services/publicacionApi'

function getEstadoAdmisionTone(estado) {
  switch (estado) {
    case 'ADMITIDO_PRIMERA_OPCION':
    case 'ADMITIDO_SEGUNDA_OPCION':
      return 'success'
    case 'APROBADO_SIN_CUPO':
      return 'warning'
    case 'NO_ADMITIDO_REPROBACION':
    case 'NO_HABILITADO':
      return 'danger'
    default:
      return 'neutral'
  }
}

export default function PublicacionResultadosPage() {
  // CU16 publica los resultados que luego consulta el postulante en CU17.
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const canPublish = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const canView = canPublish || roleNames.includes('AUTORIDAD_ACADEMICA')

  const [gestiones, setGestiones] = useState([])
  const [gestionId, setGestionId] = useState('')
  const [detalle, setDetalle] = useState(null)
  const [loading, setLoading] = useState(true)
  const [publishing, setPublishing] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  async function loadGestiones() {
    const response = await getPublicacionGestionesApi()
    setGestiones(response.data || [])
  }

  async function loadDetalle(selectedGestionId) {
    if (!selectedGestionId) {
      setDetalle(null)
      return
    }

    const response = await getPublicacionDetalleApi(selectedGestionId)
    setDetalle(response.data || null)
  }

  async function loadData() {
    try {
      setLoading(true)
      setError('')
      await loadGestiones()
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canView) {
      loadData()
    }
  }, [canView])

  useEffect(() => {
    if (!gestionId) {
      setDetalle(null)
      return
    }

    let active = true

    ;(async () => {
      try {
        setError('')
        setMessage('')
        const response = await getPublicacionDetalleApi(gestionId)

        if (active) {
          setDetalle(response.data || null)
        }
      } catch (detailError) {
        if (active) {
          setError(detailError.message)
          setDetalle(null)
        }
      }
    })()

    return () => {
      active = false
    }
  }, [gestionId])

  async function handlePublicar() {
    if (!gestionId) {
      setError('Seleccione una gestion antes de publicar resultados.')
      return
    }

    try {
      setPublishing(true)
      setError('')
      setMessage('')

      const response = await publicarResultadosApi({ gestion_id: Number(gestionId) })
      setDetalle(response.data || null)
      setMessage('Resultados publicados correctamente. Desde ahora el postulante ya puede consultar su estado.')
      await loadGestiones()
    } catch (publishError) {
      setError(publishError.message)
    } finally {
      setPublishing(false)
    }
  }

  if (!canView) {
    return <p className="feedback feedback--error">No tiene permisos para consultar la publicacion de resultados.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando publicacion de resultados...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Evaluacion, admision y resultados CUP"
        title="Publicacion de resultados"
        description="Revise los resultados generados en CU15 y luego realice la publicacion final."
      />

      {error && <p className="feedback feedback--error">{error}</p>}
      {message && <p className="feedback feedback--success">{message}</p>}

      <Card className="card--padded stack-lg">
        <div className="grid-two">
          <Select
            label="Gestion"
            value={gestionId}
            onChange={(event) => setGestionId(event.target.value)}
            options={gestiones.map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
        </div>

        <div className="notice notice--warning">
          Una vez publicados, los postulantes ya podran consultar su estado final de admision.
        </div>

        {canPublish ? (
          <Button onClick={handlePublicar} disabled={!gestionId || publishing}>
            {publishing ? 'Publicando...' : 'Publicar resultados'}
          </Button>
        ) : (
          <p className="page-description">
            La autoridad academica puede revisar resultados, pero no puede publicarlos.
          </p>
        )}
      </Card>

      {detalle ? (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Resultados generados</span>
              <strong>{detalle.validacion?.total_resultados || 0}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Publicados</span>
              <strong>{detalle.resumen?.total_publicados || 0}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Estado de publicacion</span>
              <strong>{detalle.validacion?.ya_publicada ? 'Publicada' : 'Pendiente'}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Estado de la publicacion</h2>
              <p className="page-description">
                Verifique que ya existen resultados completos de admision antes de publicar.
              </p>
            </div>

            <div className="grid-two">
              <p><strong>Total postulantes:</strong> {detalle.validacion?.total_postulantes || 0}</p>
              <p><strong>Total resultados:</strong> {detalle.validacion?.total_resultados || 0}</p>
              <p><strong>Resultados generados:</strong> {detalle.validacion?.resultados_generados ? 'Si' : 'No'}</p>
              <p><strong>Resultados completos:</strong> {detalle.validacion?.resultados_completos ? 'Si' : 'No'}</p>
              <p><strong>Ya publicada:</strong> {detalle.validacion?.ya_publicada ? 'Si' : 'No'}</p>
              <p><strong>Publicado en:</strong> {detalle.validacion?.publicado_en || 'Aun no publicado'}</p>
            </div>
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Resumen de resultados</h2>
              <p className="page-description">
                Estado general de admision previo o posterior a la publicacion.
              </p>
            </div>

            <div className="grid-two">
              <p><strong>Admitidos primera opcion:</strong> {detalle.resumen?.admitidos_primera || 0}</p>
              <p><strong>Admitidos segunda opcion:</strong> {detalle.resumen?.admitidos_segunda || 0}</p>
              <p><strong>Aprobados sin cupo:</strong> {detalle.resumen?.aprobados_sin_cupo || 0}</p>
              <p><strong>No admitidos:</strong> {detalle.resumen?.no_admitidos || 0}</p>
              <p><strong>No habilitados:</strong> {detalle.resumen?.no_habilitados || 0}</p>
            </div>
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Tabla de resultados</h2>
              <p className="page-description">
                Revision final de los resultados que luego consultara el postulante.
              </p>
            </div>

            {(detalle.resultados || []).length ? (
              <Table
                columns={[
                  { key: 'codigo_registro', label: 'Codigo' },
                  { key: 'postulante', label: 'Postulante' },
                  {
                    key: 'estado_admision',
                    label: 'Estado',
                    render: (row) => (
                      <Badge tone={getEstadoAdmisionTone(row.estado_admision)}>
                        {row.estado_admision}
                      </Badge>
                    ),
                  },
                  { key: 'carrera_admitida', label: 'Carrera admitida' },
                  { key: 'opcion_admision', label: 'Opcion' },
                  { key: 'puntaje_admision', label: 'Puntaje' },
                  { key: 'orden_merito', label: 'Orden' },
                  {
                    key: 'publicado',
                    label: 'Publicado',
                    render: (row) => row.publicado ? 'Si' : 'No',
                  },
                ]}
                rows={detalle.resultados || []}
                emptyMessage="No hay resultados de admision para esta gestion."
              />
            ) : (
              <EmptyState
                title="No existen resultados de admision."
                description="Primero ejecute CU15 para generar la base de publicacion."
              />
            )}
          </Card>
        </>
      ) : (
        <EmptyState
          title="Seleccione una gestion para revisar la publicacion."
          description="La consulta mostrara resultados generados, estado de publicacion y resumen final."
        />
      )}
    </section>
  )
}
