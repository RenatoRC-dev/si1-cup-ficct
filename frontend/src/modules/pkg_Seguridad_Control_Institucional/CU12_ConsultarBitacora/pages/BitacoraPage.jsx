import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import BitacoraFilters from '../components/BitacoraFilters'
import BitacoraTable from '../components/BitacoraTable'
import {
  getBitacoraApi,
  getBitacoraDetalleApi,
} from '../services/bitacoraApi'

const initialFilters = {
  fecha_inicio: '',
  fecha_fin: '',
  usuario_id: '',
  accion: '',
  modulo: '',
  tabla_afectada: '',
}

export default function BitacoraPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [filters, setFilters] = useState(initialFilters)
  const [registros, setRegistros] = useState([])
  const [detalle, setDetalle] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const canRead =
    roleNames.includes('ADMINISTRADOR_ACADEMICO') ||
    roleNames.includes('AUTORIDAD_ACADEMICA')

  async function loadBitacora(activeFilters = filters) {
    try {
      setLoading(true)
      setError('')

      const response = await getBitacoraApi(activeFilters)
      setRegistros(response.data || [])
    } catch (bitacoraError) {
      setError(bitacoraError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canRead) {
      loadBitacora(initialFilters)
    }
  }, [canRead])

  async function handleShowDetail(registro) {
    try {
      const response = await getBitacoraDetalleApi(registro.id)
      setDetalle(response.data)
    } catch (detailError) {
      setError(detailError.message)
    }
  }

  if (!canRead) {
    return <p className="feedback feedback--error">No tiene permisos para consultar la bitácora.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Seguridad y control institucional"
        title="Bitácora"
        description="Consulta de trazabilidad para acciones relevantes del sistema."
      />

      <BitacoraFilters
        filters={filters}
        onChange={(name, value) => setFilters((current) => ({ ...current, [name]: value }))}
        onSubmit={() => loadBitacora(filters)}
        onReset={() => {
          setFilters(initialFilters)
          loadBitacora(initialFilters)
        }}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando bitácora...</p>
      ) : (
        <BitacoraTable registros={registros} onShowDetail={handleShowDetail} />
      )}

      <Modal open={Boolean(detalle)} title="Detalle de bitácora" size="lg" onClose={() => setDetalle(null)}>
        {detalle && (
          <div className="stack-md">
            <p><strong>Acción:</strong> {detalle.accion_mostrada}</p>
            <p><strong>Acción real en BD:</strong> {detalle.accion}</p>
            <p><strong>Módulo:</strong> {detalle.modulo || '-'}</p>
            <p><strong>Tabla afectada:</strong> {detalle.tabla_afectada || '-'}</p>
            <p><strong>Descripción:</strong> {detalle.descripcion || '-'}</p>
            <p><strong>IP origen:</strong> {detalle.ip_origen || '-'}</p>
            <p><strong>Responsable:</strong> {detalle.responsable?.username || 'Sistema'}</p>
            <div>
              <strong>Datos antes</strong>
              <pre className="json-box">{JSON.stringify(detalle.datos_antes, null, 2)}</pre>
            </div>
            <div>
              <strong>Datos después</strong>
              <pre className="json-box">{JSON.stringify(detalle.datos_despues, null, 2)}</pre>
            </div>
          </div>
        )}
      </Modal>
    </section>
  )
}
