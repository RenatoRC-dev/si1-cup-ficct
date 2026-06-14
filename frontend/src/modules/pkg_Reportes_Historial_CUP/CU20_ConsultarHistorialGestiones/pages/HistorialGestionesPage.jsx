import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import PageHeader from '../../../../shared/components/PageHeader'
import HistorialComparativo from '../components/HistorialComparativo'
import {
  getHistorialGestionDetalleApi,
  getHistorialGestionesApi,
  postHistorialCompararApi,
} from '../services/historialApi'

export default function HistorialGestionesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const canView = roleNames.includes('ADMINISTRADOR_ACADEMICO') || roleNames.includes('AUTORIDAD_ACADEMICA')

  const [gestiones, setGestiones] = useState([])
  const [seleccionadas, setSeleccionadas] = useState([])
  const [detalle, setDetalle] = useState(null)
  const [comparacion, setComparacion] = useState(null)
  const [loading, setLoading] = useState(true)
  const [processing, setProcessing] = useState(false)
  const [error, setError] = useState('')

  async function loadData() {
    const response = await getHistorialGestionesApi()
    setGestiones(response.data || [])
  }

  async function handleVerDetalle(gestionId) {
    try {
      setError('')
      const response = await getHistorialGestionDetalleApi(gestionId)
      setDetalle(response.data || null)
    } catch (requestError) {
      setError(requestError.message)
    }
  }

  async function handleComparar() {
    if (seleccionadas.length < 2) {
      setError('Seleccione al menos dos gestiones para comparar.')
      return
    }

    try {
      setProcessing(true)
      setError('')
      const response = await postHistorialCompararApi({
        gestiones: seleccionadas.map(Number),
      })
      setComparacion(response.data || null)
    } catch (requestError) {
      setError(requestError.message)
    } finally {
      setProcessing(false)
    }
  }

  useEffect(() => {
    if (!canView) {
      return
    }

    ;(async () => {
      try {
        setLoading(true)
        await loadData()
      } catch (requestError) {
        setError(requestError.message)
      } finally {
        setLoading(false)
      }
    })()
  }, [canView])

  if (!canView) {
    return <p className="feedback feedback--error">No tiene permisos para consultar el historial CUP.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando historial de gestiones...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Reportes e historial CUP"
        title="Historial de gestiones CUP"
        description="Compare gestiones anteriores para revisar inscripcion, rendimiento academico, admision y uso de cupos."
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      <Card className="card--padded stack-lg">
        <div className="stack-xs">
          <p className="eyebrow">Seleccion</p>
          <h2>Gestiones para comparar</h2>
        </div>

        <div className="checkbox-list">
          {gestiones.map((item) => {
            const checked = seleccionadas.includes(String(item.id))

            return (
              <label key={item.id} className="checkbox-option">
                <input
                  type="checkbox"
                  checked={checked}
                  onChange={(event) => {
                    setSeleccionadas((current) => {
                      if (event.target.checked) {
                        return [...current, String(item.id)]
                      }

                      return current.filter((value) => value !== String(item.id))
                    })
                  }}
                />
                <div className="stack-xs">
                  <strong>{item.codigo} - {item.nombre}</strong>
                  <span className="page-description">
                    Inscritos: {item.inscritos} | Aprobados: {item.aprobados} | Admitidos: {item.admitidos}
                  </span>
                  <div className="page-actions">
                    <Button variant="ghost" size="sm" onClick={() => handleVerDetalle(item.id)}>
                      Ver detalle
                    </Button>
                  </div>
                </div>
              </label>
            )
          })}
        </div>

        <div className="page-actions">
          <Button onClick={handleComparar} disabled={processing}>
            {processing ? 'Comparando...' : 'Comparar gestiones'}
          </Button>
        </div>
      </Card>

      {detalle ? (
        <Card className="card--padded stack-md">
          <div className="stack-xs">
            <p className="eyebrow">Detalle historico</p>
            <h2>{detalle.gestion?.codigo} - {detalle.gestion?.nombre}</h2>
          </div>

          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Inscritos</span>
              <strong>{detalle.inscritos}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Aprobados</span>
              <strong>{detalle.aprobados}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Promedio</span>
              <strong>{detalle.promedio_general}</strong>
            </Card>
          </div>
        </Card>
      ) : (
        <EmptyState
          title="Seleccione una gestion para ver detalle historico."
          description="Tambien puede marcar varias gestiones para lanzar un comparativo completo."
        />
      )}

      <HistorialComparativo comparacion={comparacion} />
    </section>
  )
}
