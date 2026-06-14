import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import ConsultaDinamica from '../components/ConsultaDinamica'
import ExportButtons from '../components/ExportButtons'
import KpiCards from '../components/KpiCards'
import ReporteCharts from '../components/ReporteCharts'
import ReporteFilters from '../components/ReporteFilters'
import ReporteTable from '../components/ReporteTable'
import GrabadorVozReporte from '../../CU19_ConsultarReportesVoz/components/GrabadorVozReporte'
import {
  exportarReporteApi,
  getReporteAcademicoApi,
  getReporteAdministrativoApi,
  getReportesCatalogosApi,
  getReportesDashboardApi,
  postReporteDinamicoApi,
} from '../services/reportesApi'

const REPORTES_ADMIN = [
  { value: 'resumen_operativo', label: 'Resumen operativo' },
  { value: 'aulas_libres', label: 'Aulas libres' },
  { value: 'ocupacion_grupos', label: 'Ocupacion de grupos' },
  { value: 'pagos_requisitos', label: 'Pagos y requisitos' },
  { value: 'notas_faltantes', label: 'Notas faltantes' },
]

const REPORTES_ACADEMICOS = [
  { value: 'ranking_postulantes', label: 'Ranking de postulantes' },
  { value: 'rendimiento_materia', label: 'Rendimiento por materia' },
  { value: 'admision_carrera', label: 'Admision por carrera' },
  { value: 'aprobados_sin_cupo', label: 'Aprobados sin cupo' },
  { value: 'demanda_carrera', label: 'Demanda por carrera' },
  { value: 'genero_procedencia', label: 'Genero y procedencia' },
  { value: 'admitidos_procedencia', label: 'Admitidos por procedencia' },
  { value: 'embudo_cup', label: 'Embudo CUP' },
]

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

function downloadBlob(blob, headers, fallbackName) {
  const disposition = headers.get('content-disposition') || ''
  const match = disposition.match(/filename="?([^"]+)"?/)
  const fileName = match?.[1] || fallbackName
  const url = window.URL.createObjectURL(blob)
  const link = document.createElement('a')

  link.href = url
  link.download = fileName
  document.body.appendChild(link)
  link.click()
  link.remove()
  window.URL.revokeObjectURL(url)
}

export default function ReportesPage() {
  // Los reportes escritos se reutilizaran luego para la consulta por voz.
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const isAdmin = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const isAuthority = roleNames.includes('AUTORIDAD_ACADEMICA')
  const canView = isAdmin || isAuthority

  const [catalogos, setCatalogos] = useState({})
  const [dashboard, setDashboard] = useState(null)
  const [reporte, setReporte] = useState(null)
  const [consultaDinamica, setConsultaDinamica] = useState('')
  const [reporteDinamico, setReporteDinamico] = useState(null)
  const [reporteVoz, setReporteVoz] = useState(null)
  const [modoConsulta, setModoConsulta] = useState('escribir')
  const [tipoReporte, setTipoReporte] = useState(isAdmin ? 'resumen_operativo' : 'ranking_postulantes')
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
  const [loading, setLoading] = useState(true)
  const [loadingReporte, setLoadingReporte] = useState(false)
  const [loadingDinamico, setLoadingDinamico] = useState(false)
  const [exporting, setExporting] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const opcionesReporte = useMemo(() => {
    return isAdmin ? [...REPORTES_ADMIN, ...REPORTES_ACADEMICOS] : REPORTES_ACADEMICOS
  }, [isAdmin])

  async function loadBaseData(selectedFilters = filtros) {
    const params = normalizeFilters(selectedFilters)
    const [catalogosResponse, dashboardResponse] = await Promise.all([
      getReportesCatalogosApi(params),
      getReportesDashboardApi(params),
    ])

    const catalogoData = catalogosResponse.data || {}
    const dashboardData = dashboardResponse.data || null

    setCatalogos(catalogoData)
    setDashboard(dashboardData)

    if (!selectedFilters.gestion_id && catalogoData.gestion_actual?.id) {
      setFiltros((current) => ({
        ...current,
        gestion_id: String(catalogoData.gestion_actual.id),
      }))
    }
  }

  async function loadStaticReport(selectedFilters = filtros, selectedType = tipoReporte) {
    const params = {
      ...normalizeFilters(selectedFilters),
      tipo_reporte: selectedType,
    }

    const response = REPORTES_ADMIN.some((item) => item.value === selectedType)
      ? await getReporteAdministrativoApi(params)
      : await getReporteAcademicoApi(params)

    setReporte(response.data || null)
  }

  async function handleApplyFilters() {
    try {
      setLoadingReporte(true)
      setError('')
      setMessage('')
      await loadBaseData(filtros)
      await loadStaticReport(filtros, tipoReporte)
    } catch (requestError) {
      setError(requestError.message)
    } finally {
      setLoadingReporte(false)
    }
  }

  async function handleConsultaDinamica() {
    try {
      setLoadingDinamico(true)
      setError('')
      setMessage('')
      const response = await postReporteDinamicoApi({
        consulta: consultaDinamica,
        ...normalizeFilters(filtros),
      })
      setReporteDinamico(response.data || null)
      setReporteVoz(null)
      setMessage('Consulta dinamica generada correctamente.')
    } catch (requestError) {
      setError(requestError.message)
      setReporteDinamico(null)
    } finally {
      setLoadingDinamico(false)
    }
  }

  async function handleExport(formato) {
    try {
      setExporting(true)
      setError('')
      setMessage('')
      const response = await exportarReporteApi({
        tipo_reporte: reporteDinamico ? null : tipoReporte,
        formato,
        gestion_id: filtros.gestion_id ? Number(filtros.gestion_id) : undefined,
        filtros: normalizeFilters(filtros),
        consulta_dinamica: reporteDinamico ? consultaDinamica : undefined,
      })
      downloadBlob(response.blob, response.headers, `reporte-cup.${formato}`)
      setMessage(`Exportacion ${formato.toUpperCase()} generada correctamente.`)
    } catch (requestError) {
      setError(requestError.message)
      setMessage('')
    } finally {
      setExporting(false)
    }
  }

  useEffect(() => {
    if (!canView) {
      return
    }

    ;(async () => {
      try {
        setLoading(true)
        await loadBaseData()
      } catch (requestError) {
        setError(requestError.message)
      } finally {
        setLoading(false)
      }
    })()
  }, [canView])

  useEffect(() => {
    if (!canView || !catalogos.gestion_actual) {
      return
    }

    ;(async () => {
      try {
        setLoadingReporte(true)
        await loadStaticReport({
          ...filtros,
          gestion_id: filtros.gestion_id || String(catalogos.gestion_actual.id),
        }, tipoReporte)
      } catch (requestError) {
        setError(requestError.message)
      } finally {
        setLoadingReporte(false)
      }
    })()
  }, [canView, tipoReporte, catalogos.gestion_actual])

  if (!canView) {
    return <p className="feedback feedback--error">No tiene permisos para consultar reportes e historial CUP.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando dashboard de reportes...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Reportes e historial CUP"
        title="Dashboard de reportes"
        description={isAdmin
          ? 'Vista operativa para controlar inscripciones, grupos, pagos, evaluaciones y flujo de resultados.'
          : 'Vista ejecutiva para supervisar aprobacion, admision, cupos y comparativos institucionales.'}
        actions={<ExportButtons onExport={handleExport} loading={exporting} disabled={!reporte && !reporteDinamico} />}
      />

      {error && <p className="feedback feedback--error">{error}</p>}
      {message && <p className="feedback feedback--success">{message}</p>}

      <Card className="card--padded stack-lg">
        <ReporteFilters
          filtros={filtros}
          catalogos={catalogos}
          onChange={(field, value) => setFiltros((current) => ({ ...current, [field]: value }))}
          onSubmit={handleApplyFilters}
          loading={loadingReporte}
        />

        <div className="grid-two">
          <Select
            label="Reporte estatico"
            value={tipoReporte}
            onChange={(event) => setTipoReporte(event.target.value)}
            options={opcionesReporte}
          />
          <div className="page-actions report-selector-actions">
            <Button onClick={() => loadStaticReport(filtros, tipoReporte)} disabled={loadingReporte}>
              {loadingReporte ? 'Generando...' : 'Ver reporte'}
            </Button>
          </div>
        </div>
      </Card>

      {dashboard ? (
        <>
          <KpiCards kpis={dashboard.kpis || {}} />
          <ReporteCharts secciones={dashboard.secciones || {}} />
        </>
      ) : (
        <EmptyState
          title="No hay dashboard disponible."
          description="Revise los filtros y vuelva a intentar."
        />
      )}

      {reporte ? (
        <ReporteTable title={reporte.titulo} reporte={reporte} />
      ) : null}

      <Card className="card--padded stack-lg">
        <div className="stack-xs">
          <p className="eyebrow">Consulta</p>
          <h2>Reporte dinamico seguro</h2>
          <p className="page-description">
            Elija si desea escribir o dictar la consulta. La logica del reporte sigue siendo controlada.
          </p>
        </div>

        <div className="page-actions">
          <Button variant={modoConsulta === 'escribir' ? 'primary' : 'secondary'} onClick={() => setModoConsulta('escribir')}>
            Escribir
          </Button>
          <Button variant={modoConsulta === 'dictar' ? 'primary' : 'secondary'} onClick={() => setModoConsulta('dictar')}>
            Dictar
          </Button>
        </div>

        {modoConsulta === 'escribir' ? (
          <ConsultaDinamica
            consulta={consultaDinamica}
            onChange={setConsultaDinamica}
            onSubmit={handleConsultaDinamica}
            loading={loadingDinamico}
          />
        ) : (
          <GrabadorVozReporte
            filtros={normalizeFilters(filtros)}
            onResultado={(data) => {
              setReporteVoz(data)
              setReporteDinamico(null)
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
        )}
      </Card>

      {reporteDinamico ? (
        <ReporteTable
          title={`Consulta dinamica: ${reporteDinamico.intencion}`}
          reporte={{
            titulo: reporteDinamico.resumen,
            columnas: (reporteDinamico.columnas || []).map((item) => ({
              key: item,
              label: item.replaceAll('_', ' '),
            })),
            filas: reporteDinamico.filas || [],
          }}
        />
      ) : null}

      {reporteVoz ? (
        <ReporteTable
          title={`Consulta por voz: ${reporteVoz.intencion}`}
          reporte={{
            titulo: reporteVoz.resumen,
            columnas: (reporteVoz.columnas || []).map((item) => ({
              key: item,
              label: item.replaceAll('_', ' '),
            })),
            filas: reporteVoz.filas || [],
          }}
        />
      ) : null}
    </section>
  )
}
