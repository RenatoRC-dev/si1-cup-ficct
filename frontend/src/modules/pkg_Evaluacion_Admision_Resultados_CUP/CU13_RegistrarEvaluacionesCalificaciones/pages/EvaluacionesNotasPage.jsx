import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import Table from '../../../../shared/components/Table'
import EvaluacionForm from '../components/EvaluacionForm'
import NotasTable from '../components/NotasTable'
import {
  changeEstadoEvaluacionApi,
  createEvaluacionApi,
  getCalificacionesApi,
  getEvaluacionDetalleApi,
  getEvaluacionesApi,
  getEvaluacionesCatalogosApi,
  saveCalificacionesLoteApi,
  updateEvaluacionApi,
} from '../services/evaluacionesApi'

export default function EvaluacionesNotasPage() {
  // CU13 prepara las notas que luego usa CU14.
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const canAdmin = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const canDocente = roleNames.includes('DOCENTE')

  const [catalogos, setCatalogos] = useState({
    gestiones: [],
    grupos: [],
    evaluaciones: [],
  })
  const [evaluaciones, setEvaluaciones] = useState([])
  const [filtros, setFiltros] = useState({
    gestion_id: '',
    grupo_id: '',
    grupo_materia_id: '',
    evaluacion_config_id: '',
  })
  const [evaluacionEditando, setEvaluacionEditando] = useState(null)
  const [detalleNotas, setDetalleNotas] = useState(null)
  const [notasForm, setNotasForm] = useState({})
  const [loading, setLoading] = useState(true)
  const [savingEvaluacion, setSavingEvaluacion] = useState(false)
  const [savingNotas, setSavingNotas] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const gruposFiltrados = useMemo(
    () => catalogos.grupos.filter((item) => String(item.gestion_id) === String(filtros.gestion_id)),
    [catalogos.grupos, filtros.gestion_id],
  )

  const grupoSeleccionado = useMemo(
    () => gruposFiltrados.find((item) => String(item.id) === String(filtros.grupo_id)) || null,
    [gruposFiltrados, filtros.grupo_id],
  )

  const materiasFiltradas = grupoSeleccionado?.grupo_materias || []

  const evaluacionesFiltradas = useMemo(() => (
    evaluaciones.filter((item) => (
      String(item.gestion_id) === String(filtros.gestion_id)
      && String(item.gestion_materia_id) === String(
        materiasFiltradas.find((materia) => String(materia.id) === String(filtros.grupo_materia_id))?.gestion_materia_id || ''
      )
    ))
  ), [evaluaciones, filtros.gestion_id, filtros.grupo_materia_id, materiasFiltradas])

  const evaluacionSeleccionada = useMemo(
    () => evaluaciones.find((item) => String(item.id) === String(filtros.evaluacion_config_id)) || null,
    [evaluaciones, filtros.evaluacion_config_id],
  )

  const prefillForm = useMemo(() => {
    const materiaSeleccionada = materiasFiltradas.find((item) => String(item.id) === String(filtros.grupo_materia_id))

    return {
      gestion_id: filtros.gestion_id || '',
      gestion_materia_id: materiaSeleccionada?.gestion_materia_id || '',
    }
  }, [filtros.gestion_id, filtros.grupo_materia_id, materiasFiltradas])

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      const [catalogosResponse, evaluacionesResponse] = await Promise.all([
        getEvaluacionesCatalogosApi(),
        getEvaluacionesApi(),
      ])

      setCatalogos(catalogosResponse.data || { gestiones: [], grupos: [], evaluaciones: [] })
      setEvaluaciones(evaluacionesResponse.data || [])
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canAdmin || canDocente) {
      loadData()
    }
  }, [canAdmin, canDocente])

  function resetNotas() {
    setDetalleNotas(null)
    setNotasForm({})
  }

  function handleFiltroChange(event) {
    const { name, value } = event.target
    setError('')
    setMessage('')

    setFiltros((current) => {
      if (name === 'gestion_id') {
        return {
          gestion_id: value,
          grupo_id: '',
          grupo_materia_id: '',
          evaluacion_config_id: '',
        }
      }

      if (name === 'grupo_id') {
        return {
          ...current,
          grupo_id: value,
          grupo_materia_id: '',
          evaluacion_config_id: '',
        }
      }

      if (name === 'grupo_materia_id') {
        return {
          ...current,
          grupo_materia_id: value,
          evaluacion_config_id: '',
        }
      }

      return {
        ...current,
        [name]: value,
      }
    })

    if (name !== 'evaluacion_config_id') {
      setEvaluacionEditando(null)
    }

    resetNotas()
  }

  async function handleGuardarEvaluacion(payload) {
    try {
      setSavingEvaluacion(true)
      setError('')
      setMessage('')

      if (evaluacionEditando?.id) {
        await updateEvaluacionApi(evaluacionEditando.id, payload)
        setMessage('Evaluacion actualizada correctamente.')
      } else {
        await createEvaluacionApi(payload)
        setMessage('Evaluacion registrada correctamente.')
      }

      setEvaluacionEditando(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSavingEvaluacion(false)
    }
  }

  async function handleEditarEvaluacion() {
    if (!filtros.evaluacion_config_id) {
      setError('Seleccione una evaluacion para editar.')
      return
    }

    try {
      setError('')
      const response = await getEvaluacionDetalleApi(filtros.evaluacion_config_id)
      setEvaluacionEditando(response.data)
      setMessage('')
    } catch (detailError) {
      setError(detailError.message)
    }
  }

  async function handleCambiarEstado() {
    if (!evaluacionSeleccionada) {
      setError('Seleccione una evaluacion para cambiar su estado.')
      return
    }

    try {
      setError('')
      setMessage('')
      await changeEstadoEvaluacionApi(
        evaluacionSeleccionada.id,
        evaluacionSeleccionada.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO',
      )
      await loadData()
      setMessage('Estado de la evaluacion actualizado correctamente.')
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleConsultarNotas() {
    if (!filtros.gestion_id || !filtros.grupo_materia_id || !filtros.evaluacion_config_id) {
      setError('Seleccione gestion, grupo, materia y evaluacion para consultar notas.')
      return
    }

    try {
      setError('')
      setMessage('')

      const response = await getCalificacionesApi({
        gestion_id: filtros.gestion_id,
        grupo_materia_id: filtros.grupo_materia_id,
        evaluacion_config_id: filtros.evaluacion_config_id,
      })

      const detalle = response.data
      setDetalleNotas(detalle)
      setNotasForm(
        (detalle.postulantes || []).reduce((accumulator, item) => ({
          ...accumulator,
          [item.postulante_id]: item.nota ?? '',
        }), {}),
      )
    } catch (loadError) {
      setError(loadError.message)
    }
  }

  function handleNotaChange(postulanteId, value) {
    setNotasForm((current) => ({
      ...current,
      [postulanteId]: value,
    }))
  }

  async function handleGuardarNotas() {
    if (!detalleNotas) {
      setError('Primero cargue la lista de postulantes antes de guardar notas.')
      return
    }

    const calificaciones = (detalleNotas.postulantes || []).map((item) => {
      const nota = notasForm[item.postulante_id]

      return {
        postulante_id: item.postulante_id,
        nota,
      }
    })

    const incompletas = calificaciones.some((item) => item.nota === '' || item.nota === null || item.nota === undefined)

    if (incompletas) {
      setError('Todas las notas deben tener un valor antes de guardar.')
      return
    }

    const invalidas = calificaciones.some((item) => Number(item.nota) < 0 || Number(item.nota) > 100)

    if (invalidas) {
      setError('Todas las notas deben estar entre 0 y 100.')
      return
    }

    try {
      setSavingNotas(true)
      setError('')
      setMessage('')

      const response = await saveCalificacionesLoteApi({
        gestion_id: Number(filtros.gestion_id),
        grupo_materia_id: Number(filtros.grupo_materia_id),
        evaluacion_config_id: Number(filtros.evaluacion_config_id),
        calificaciones: calificaciones.map((item) => ({
          postulante_id: item.postulante_id,
          nota: Number(item.nota),
        })),
      })

      setDetalleNotas(response.data?.detalle || null)
      setNotasForm(
        (response.data?.detalle?.postulantes || []).reduce((accumulator, item) => ({
          ...accumulator,
          [item.postulante_id]: item.nota ?? '',
        }), {}),
      )
      setMessage('Notas guardadas correctamente.')
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSavingNotas(false)
    }
  }

  if (!canAdmin && !canDocente) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar evaluaciones y notas.</p>
  }

  if (loading) {
    return <p className="feedback">Cargando evaluaciones y notas...</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Evaluacion, admision y resultados CUP"
        title="Evaluaciones y notas"
        description="Configure evaluaciones por materia y registre notas por grupo para preparar el calculo de aprobacion."
        actions={(
          <Button variant="secondary" onClick={handleConsultarNotas}>
            Cargar postulantes
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}
      {message && <p className="feedback feedback--success">{message}</p>}

      <Card className="card--padded stack-lg">
        <div className="stack-sm">
          <h2>Filtros de trabajo</h2>
          <p className="page-description">
            Seleccione primero la gestion, luego el grupo, la materia y finalmente la evaluacion.
          </p>
        </div>

        <div className="grid-two">
          <Select
            label="Gestion"
            name="gestion_id"
            value={filtros.gestion_id}
            onChange={handleFiltroChange}
            options={catalogos.gestiones.map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Grupo"
            name="grupo_id"
            value={filtros.grupo_id}
            onChange={handleFiltroChange}
            options={gruposFiltrados.map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
            placeholder={filtros.gestion_id ? 'Seleccione un grupo' : 'Primero seleccione una gestion'}
          />
          <Select
            label="Materia"
            name="grupo_materia_id"
            value={filtros.grupo_materia_id}
            onChange={handleFiltroChange}
            options={materiasFiltradas.map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
            placeholder={filtros.grupo_id ? 'Seleccione una materia' : 'Primero seleccione un grupo'}
          />
          <Select
            label="Evaluacion"
            name="evaluacion_config_id"
            value={filtros.evaluacion_config_id}
            onChange={handleFiltroChange}
            options={evaluacionesFiltradas.map((item) => ({
              value: item.id,
              label: `${item.numero_evaluacion} - ${item.nombre} (${item.estado})`,
            }))}
            placeholder={filtros.grupo_materia_id ? 'Seleccione una evaluacion' : 'Primero seleccione una materia'}
          />
        </div>
      </Card>

      {canAdmin ? (
        <section className="stack-lg">
          <div className="page-header">
            <div className="stack-sm">
              <h2>Configuracion de evaluaciones</h2>
              <p className="page-description">
                Registre las evaluaciones por materia. Lo normal es usar 3 evaluaciones con 30, 30 y 40.
              </p>
              <p className="page-description">
                La suma de ponderaciones por materia no debe superar 100. Para calcular aprobacion debe sumar 100.
              </p>
            </div>
            <div className="page-header__actions">
              <Button variant="secondary" onClick={() => setEvaluacionEditando(null)}>
                Nueva evaluacion
              </Button>
              <Button onClick={handleEditarEvaluacion}>
                Editar evaluacion seleccionada
              </Button>
              <Button variant="secondary" onClick={handleCambiarEstado}>
                Cambiar estado
              </Button>
            </div>
          </div>

          <EvaluacionForm
            evaluacion={evaluacionEditando}
            grupos={catalogos.grupos}
            gestiones={catalogos.gestiones}
            prefill={prefillForm}
            onSubmit={handleGuardarEvaluacion}
            onCancel={() => setEvaluacionEditando(null)}
            loading={savingEvaluacion}
          />
        </section>
      ) : null}

      <Card className="card--padded stack-lg">
        <div className="stack-sm">
          <h2>Evaluaciones registradas</h2>
          <p className="page-description">
            Lista de evaluaciones disponibles para la gestion y materia seleccionadas.
          </p>
        </div>

        {evaluacionesFiltradas.length ? (
          <Table
            columns={[
              { key: 'numero_evaluacion', label: 'Nro.' },
              { key: 'nombre', label: 'Nombre' },
              { key: 'ponderacion', label: 'Ponderacion' },
              {
                key: 'estado',
                label: 'Estado',
                render: (row) => (
                  <Badge tone={row.estado === 'ACTIVO' ? 'success' : 'neutral'}>
                    {row.estado}
                  </Badge>
                ),
              },
            ]}
            rows={evaluacionesFiltradas}
            emptyMessage="No existen evaluaciones para la materia seleccionada."
          />
        ) : (
          <EmptyState
            title="No existen evaluaciones para esta materia."
            description="Si es administrador, registre primero la configuracion de evaluacion."
          />
        )}
      </Card>

      <Card className="card--padded stack-lg">
        <div className="stack-sm">
          <h2>Notas del grupo</h2>
          <p className="page-description">
            Admin y docente pueden registrar o corregir notas solo con los filtros completos.
          </p>
        </div>

        {detalleNotas ? (
          <div className="stack-lg">
            <div className="badge-list">
              <Badge tone="info">{detalleNotas.grupo?.codigo || 'Sin grupo'}</Badge>
              <Badge tone="info">{detalleNotas.materia?.nombre || 'Sin materia'}</Badge>
              <Badge tone={detalleNotas.evaluacion?.estado === 'ACTIVO' ? 'success' : 'neutral'}>
                {detalleNotas.evaluacion?.nombre || 'Sin evaluacion'}
              </Badge>
            </div>

            <NotasTable
              rows={detalleNotas.postulantes || []}
              notas={notasForm}
              onChange={handleNotaChange}
              onSubmit={handleGuardarNotas}
              loading={savingNotas}
            />
          </div>
        ) : (
          <EmptyState
            title="Aun no se cargaron postulantes."
            description="Complete los filtros y use el boton de carga para consultar las notas."
          />
        )}
      </Card>
    </section>
  )
}
