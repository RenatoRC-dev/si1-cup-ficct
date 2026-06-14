import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import PageHeader from '../../../../shared/components/PageHeader'
import ReporteFilters from '../../CU18_GenerarReportes/components/ReporteFilters'
import ReporteTable from '../../CU18_GenerarReportes/components/ReporteTable'
import { getReportesCatalogosApi } from '../../CU18_GenerarReportes/services/reportesApi'
import GrabadorVozReporte from '../components/GrabadorVozReporte'

function normalizeFilters(filtros) {
  const next = {}

  Object.entries(filtros).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
      next[key] = ['gestion_id', 'carrera_id', 'grupo_id', 'materia_id', 'ciudad_id', 'turno_id', 'bloque_horario_id', 'limit'].includes(key)
        ? Number(value)
        : value
    }
  })

  return next
}

export default function ReportesVozPage() {
  // La transcripcion no se muestra; solo se usa para consultar el reporte dinamico.
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const canView = roleNames.includes('ADMINISTRADOR_ACADEMICO') || roleNames.includes('AUTORIDAD_ACADEMICA')

  const [catalogos, setCatalogos] = useState({})
  const [filtros, setFiltros] = useState({
    gestion_id: '',
    carrera_id: '',
    grupo_id: '',
    materia_id: '',
    sexo: '',
    ciudad_id: '',
    estado: '',
    dia_semana: '',
    turno_id: '',
    bloque_horario_id: '',
    limit: '20',
  })
  const [reporte, setReporte] = useState(null)
  const [loading, setLoading] = useState(true)
  const [loadingCatalogos, setLoadingCatalogos] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  async function cargarCatalogos(selectedFilters = filtros) {
    const response = await getReportesCatalogosApi(normalizeFilters(selectedFilters))
    const data = response.data || {}
    setCatalogos(data)

    if (!selectedFilters.gestion_id && data.gestion_actual?.id) {
      setFiltros((current) => ({
        ...current,
        gestion_id: String(data.gestion_actual.id),
      }))
    }
  }

  async function aplicarFiltros() {
    try {
      setLoadingCatalogos(true)
      setError('')
      await cargarCatalogos(filtros)
    } catch (requestError) {
      setError(requestError.message)
    } finally {
      setLoadingCatalogos(false)
    }
  }

  useEffect(() => {
    if (!canView) {
      return
    }

    ;(async () => {
      try {
        setLoading(true)
        await cargarCatalogos()
      } catch (requestError) {
        setError(requestError.message)
      } finally {
        setLoading(false)
      }
    })()
  }, [canView])

  if (!canView) {
    return <p className="feedback feedback--error">No tiene permisos para consultar reportes por voz.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando consulta por voz...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Reportes e historial CUP"
        title="Consulta por voz"
        description="Presione grabar, dicte su consulta y el sistema generara el reporte."
      />

      {error && <p className="feedback feedback--error">{error}</p>}
      {message && <p className="feedback feedback--success">{message}</p>}

      <Card className="card--padded stack-lg">
        <ReporteFilters
          filtros={filtros}
          catalogos={catalogos}
          onChange={(field, value) => setFiltros((current) => ({ ...current, [field]: value }))}
          onSubmit={aplicarFiltros}
          loading={loadingCatalogos}
        />
      </Card>

      <Card className="card--padded stack-lg">
        <div className="stack-xs">
          <p className="eyebrow">Consulta por voz</p>
          <h2>Reporte guiado con audio</h2>
          <p className="page-description">
            El sistema transcribe el audio y consulta el motor dinamico interno sin mostrarle el texto.
          </p>
        </div>

        <GrabadorVozReporte
          filtros={normalizeFilters(filtros)}
          onResultado={(data) => {
            setReporte(data)
            setError('')
            setMessage('Reporte por voz generado correctamente.')
          }}
          onError={(value) => {
            setError(value)
            if (value) {
              setMessage('')
            }
          }}
        />
      </Card>

      {reporte ? (
        <ReporteTable
          title={`Consulta por voz: ${reporte.intencion}`}
          reporte={{
            titulo: reporte.resumen,
            columnas: (reporte.columnas || []).map((item) => ({
              key: item,
              label: item.replaceAll('_', ' '),
            })),
            filas: reporte.filas || [],
          }}
        />
      ) : (
        <EmptyState
          title="Aun no hay consulta por voz."
          description="Grabe una consulta corta como: Dame los 3 estudiantes con mejor nota."
        />
      )}
    </section>
  )
}
