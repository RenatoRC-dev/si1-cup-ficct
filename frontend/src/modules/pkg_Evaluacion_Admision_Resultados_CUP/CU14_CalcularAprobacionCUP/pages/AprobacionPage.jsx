import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import Table from '../../../../shared/components/Table'
import {
  calcularAprobacionApi,
  getAprobacionDetalleApi,
  getAprobacionGestionesApi,
  getAprobacionResultadosApi,
} from '../services/aprobacionApi'

export default function AprobacionPage() {
  // CU14 usa las notas registradas en CU13.
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  const [gestiones, setGestiones] = useState([])
  const [gestionId, setGestionId] = useState('')
  const [detalle, setDetalle] = useState(null)
  const [loading, setLoading] = useState(true)
  const [calculating, setCalculating] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  async function loadGestiones() {
    const response = await getAprobacionGestionesApi()
    setGestiones(response.data || [])
  }

  async function loadDetalle(selectedGestionId, useResultadosRoute = false) {
    if (!selectedGestionId) {
      setDetalle(null)
      return
    }

    const response = useResultadosRoute
      ? await getAprobacionResultadosApi(selectedGestionId)
      : await getAprobacionDetalleApi(selectedGestionId)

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
    if (canManage) {
      loadData()
    }
  }, [canManage])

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
        const response = await getAprobacionDetalleApi(gestionId)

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

  async function handleCalcular() {
    if (!gestionId) {
      setError('Seleccione una gestion antes de calcular la aprobacion.')
      return
    }

    try {
      setCalculating(true)
      setError('')
      setMessage('')

      await calcularAprobacionApi({ gestion_id: Number(gestionId) })
      await loadDetalle(gestionId, true)
      setMessage('Calculo de aprobacion ejecutado correctamente.')
    } catch (calculateError) {
      setError(calculateError.message)
    } finally {
      setCalculating(false)
    }
  }

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para calcular la aprobacion CUP.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando aprobacion CUP...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Evaluacion, admision y resultados CUP"
        title="Aprobacion CUP"
        description="Revise validaciones previas y ejecute el calculo academico de la gestion seleccionada."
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

        <Button onClick={handleCalcular} disabled={!gestionId || calculating}>
          {calculating ? 'Calculando...' : 'Calcular aprobacion'}
        </Button>
      </Card>

      {detalle ? (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Postulantes habilitados</span>
              <strong>{detalle.validacion?.postulantes_habilitados || 0}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Calificaciones registradas</span>
              <strong>
                {detalle.validacion?.total_calificaciones_registradas || 0}
                {' / '}
                {detalle.validacion?.total_calificaciones_esperadas || 0}
              </strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Promedio general</span>
              <strong>{detalle.resumen?.promedio_general || 0}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Validacion previa</h2>
              <p className="page-description">
                El calculo solo es confiable cuando ya existen evaluaciones activas y notas completas.
              </p>
            </div>

            <div className="grid-two">
              <p><strong>Materias activas:</strong> {detalle.validacion?.materias_activas || 0}</p>
              <p><strong>Grupo-materias activas:</strong> {detalle.validacion?.grupo_materias_activas || 0}</p>
              <p><strong>Evaluaciones activas:</strong> {detalle.validacion?.evaluaciones_activas || 0}</p>
              <p><strong>Materias validadas:</strong> {detalle.validacion?.materias_validadas || 0}</p>
              <p><strong>Evaluaciones requeridas:</strong> {detalle.validacion?.evaluaciones_requeridas || 0}</p>
              <p><strong>Ponderaciones correctas:</strong> {detalle.validacion?.ponderaciones_correctas ? 'Si' : 'No'}</p>
              <p><strong>Faltantes:</strong> {detalle.validacion?.faltantes || 0}</p>
            </div>

            {(detalle.validacion?.detalle_faltantes || []).length ? (
              <Table
                columns={[
                  { key: 'codigo_registro', label: 'Codigo' },
                  { key: 'nombre_completo', label: 'Postulante' },
                  { key: 'grupo_codigo', label: 'Grupo' },
                  { key: 'materia_nombre', label: 'Materia' },
                  { key: 'numero_evaluacion', label: 'Evaluacion' },
                ]}
                rows={detalle.validacion?.detalle_faltantes || []}
                emptyMessage="No hay faltantes."
              />
            ) : (
              <p className="feedback feedback--success">Las notas necesarias ya estan completas para esta gestion.</p>
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Resumen academico</h2>
              <p className="page-description">
                Resultado general de aprobados, reprobados y pendientes despues del calculo.
              </p>
            </div>

            <div className="grid-two">
              <p><strong>Total postulantes:</strong> {detalle.resumen?.total_postulantes || 0}</p>
              <p><strong>Aprobados:</strong> {detalle.resumen?.aprobados || 0}</p>
              <p><strong>Reprobados:</strong> {detalle.resumen?.reprobados || 0}</p>
              <p><strong>Pendientes:</strong> {detalle.resumen?.pendientes || 0}</p>
            </div>
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Resultados academicos</h2>
              <p className="page-description">
                Lista de postulantes con su promedio general y estado final academico.
              </p>
            </div>

            {(detalle.resultados_academicos || []).length ? (
              <Table
                columns={[
                  {
                    key: 'codigo_registro',
                    label: 'Codigo',
                    render: (row) => row.postulante?.codigo_registro || 'Sin codigo',
                  },
                  {
                    key: 'postulante',
                    label: 'Postulante',
                    render: (row) => row.postulante?.nombre_completo || 'Sin nombre',
                  },
                  { key: 'promedio_general', label: 'Promedio' },
                  { key: 'estado', label: 'Estado' },
                ]}
                rows={detalle.resultados_academicos || []}
                emptyMessage="Todavia no existen resultados academicos calculados."
              />
            ) : (
              <EmptyState
                title="Todavia no existen resultados academicos."
                description="Complete las notas de CU13 y luego ejecute el calculo."
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Resultados por materia</h2>
              <p className="page-description">
                Detalle del promedio por materia para cada postulante de la gestion.
              </p>
            </div>

            {(detalle.resultados_materia || []).length ? (
              <Table
                columns={[
                  {
                    key: 'codigo_registro',
                    label: 'Codigo',
                    render: (row) => row.postulante?.codigo_registro || 'Sin codigo',
                  },
                  {
                    key: 'postulante',
                    label: 'Postulante',
                    render: (row) => row.postulante?.nombre_completo || 'Sin nombre',
                  },
                  {
                    key: 'materia',
                    label: 'Materia',
                    render: (row) => row.materia?.nombre || 'Sin materia',
                  },
                  { key: 'promedio_materia', label: 'Promedio' },
                  { key: 'estado', label: 'Estado' },
                ]}
                rows={detalle.resultados_materia || []}
                emptyMessage="Todavia no existen resultados por materia calculados."
              />
            ) : (
              <EmptyState
                title="Todavia no existen resultados por materia."
                description="Las notas registradas en CU13 son la base para este detalle."
              />
            )}
          </Card>
        </>
      ) : (
        <EmptyState
          title="Seleccione una gestion para revisar su estado."
          description="No se permite calcular la aprobacion sin una gestion seleccionada."
        />
      )}
    </section>
  )
}
