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
  asignarAdmisionApi,
  getAdmisionDetalleApi,
  getAdmisionGestionesApi,
} from '../services/admisionApi'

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

export default function AdmisionPage() {
  // CU15 asigna cupos usando los resultados academicos de CU14.
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const canAssign = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const canView = canAssign || roleNames.includes('AUTORIDAD_ACADEMICA')

  const [gestiones, setGestiones] = useState([])
  const [gestionId, setGestionId] = useState('')
  const [detalle, setDetalle] = useState(null)
  const [loading, setLoading] = useState(true)
  const [processing, setProcessing] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  async function loadGestiones() {
    const response = await getAdmisionGestionesApi()
    setGestiones(response.data || [])
  }

  async function loadDetalle(selectedGestionId) {
    if (!selectedGestionId) {
      setDetalle(null)
      return
    }

    const response = await getAdmisionDetalleApi(selectedGestionId)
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
        const response = await getAdmisionDetalleApi(gestionId)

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

  async function handleAsignar() {
    if (!gestionId) {
      setError('Seleccione una gestion antes de asignar la admision.')
      return
    }

    try {
      setProcessing(true)
      setError('')
      setMessage('')

      const response = await asignarAdmisionApi({ gestion_id: Number(gestionId) })
      setDetalle(response.data || null)
      setMessage('Admision por cupos ejecutada correctamente.')
      await loadGestiones()
    } catch (assignError) {
      setError(assignError.message)
    } finally {
      setProcessing(false)
    }
  }

  if (!canView) {
    return <p className="feedback feedback--error">No tiene permisos para consultar la admision por cupos.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando admision por cupos...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Evaluacion, admision y resultados CUP"
        title="Admision por cupos"
        description="Revise los aprobados de CU14, los cupos por carrera y luego ejecute la asignacion final de admision."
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

        {canAssign ? (
          <Button onClick={handleAsignar} disabled={!gestionId || processing}>
            {processing ? 'Asignando...' : 'Asignar admision'}
          </Button>
        ) : (
          <p className="page-description">
            La autoridad academica puede revisar resultados, pero no ejecutar la asignacion.
          </p>
        )}
      </Card>

      {detalle ? (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Aprobados academicos</span>
              <strong>{detalle.validacion?.aprobados_academicos || 0}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Cupos totales</span>
              <strong>{detalle.resumen?.cupos_totales || 0}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Resultados generados</span>
              <strong>{detalle.resumen?.total_resultados || 0}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Validacion previa</h2>
              <p className="page-description">
                La admision solo puede ejecutarse si existen resultados academicos y cupos activos.
              </p>
            </div>

            <div className="grid-two">
              <p><strong>Resultados academicos generados:</strong> {detalle.validacion?.resultados_academicos_generados ? 'Si' : 'No'}</p>
              <p><strong>Aprobados postulantes:</strong> {detalle.validacion?.aprobados_academicos || 0}</p>
              <p><strong>Carreras con cupo activo:</strong> {detalle.validacion?.cupos_activos || 0}</p>
              <p><strong>Cupos totales:</strong> {detalle.validacion?.cupos_totales || 0}</p>
              <p><strong>Resultados de admision existentes:</strong> {detalle.validacion?.resultados_admision_existentes || 0}</p>
              <p><strong>Publicado:</strong> {detalle.validacion?.publicado ? 'Si' : 'No'}</p>
            </div>
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Cupos por carrera</h2>
              <p className="page-description">
                Resumen de cupos disponibles para la gestion seleccionada.
              </p>
            </div>

            {(detalle.cupos || []).length ? (
              <Table
                columns={[
                  { key: 'codigo', label: 'Codigo' },
                  { key: 'nombre', label: 'Carrera' },
                  { key: 'cupo', label: 'Cupo' },
                  { key: 'estado', label: 'Estado' },
                ]}
                rows={detalle.cupos || []}
                emptyMessage="No existen cupos activos configurados."
              />
            ) : (
              <EmptyState
                title="No existen cupos activos."
                description="Primero configure los cupos por carrera para esta gestion."
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Resultados de admision</h2>
              <p className="page-description">
                Lista preliminar o final segun el estado de publicacion de la gestion.
              </p>
            </div>

            {(detalle.resultados || []).length ? (
              <Table
                columns={[
                  { key: 'codigo_registro', label: 'Codigo' },
                  { key: 'postulante', label: 'Postulante' },
                  { key: 'promedio', label: 'Promedio' },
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
                  { key: 'orden_merito', label: 'Orden' },
                  {
                    key: 'publicado',
                    label: 'Publicado',
                    render: (row) => row.publicado ? 'Si' : 'No',
                  },
                ]}
                rows={detalle.resultados || []}
                emptyMessage="Todavia no existen resultados de admision."
              />
            ) : (
              <EmptyState
                title="Todavia no existen resultados de admision."
                description="Primero ejecute la asignacion cuando CU14 ya este calculado."
              />
            )}
          </Card>
        </>
      ) : (
        <EmptyState
          title="Seleccione una gestion para revisar la admision."
          description="La consulta mostrara validaciones, cupos y resultados de admision."
        />
      )}
    </section>
  )
}
