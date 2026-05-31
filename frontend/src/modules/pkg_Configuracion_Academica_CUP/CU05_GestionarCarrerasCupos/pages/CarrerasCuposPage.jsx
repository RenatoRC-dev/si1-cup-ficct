import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import Table from '../../../../shared/components/Table'
import { getEstadoTone } from '../../../../shared/utils/formatters'
import CarreraForm from '../components/CarreraForm'
import CuposForm from '../components/CuposForm'
import {
  changeEstadoCarreraApi,
  createCarreraApi,
  getCarrerasApi,
  getCarreraDetalleApi,
  getCuposGestionApi,
  getGestionesConfigApi,
  saveCuposGestionApi,
  updateCarreraApi,
} from '../services/carrerasCuposApi'

export default function CarrerasCuposPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [carreras, setCarreras] = useState([])
  const [gestiones, setGestiones] = useState([])
  const [selectedGestionId, setSelectedGestionId] = useState('')
  const [cuposData, setCuposData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalOpen, setModalOpen] = useState(false)
  const [selectedCarrera, setSelectedCarrera] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const gestionCerrada = cuposData?.gestion?.estado === 'CERRADA'
  const resumen = useMemo(() => ({
    carrerasActivas: carreras.filter((item) => item.estado === 'ACTIVO').length,
    gestionesDisponibles: gestiones.length,
    gestionesCerradas: gestiones.filter((item) => item.estado === 'CERRADA').length,
  }), [carreras, gestiones])

  async function loadBaseData() {
    try {
      setLoading(true)
      setError('')

      const [carrerasResponse, gestionesResponse] = await Promise.all([
        getCarrerasApi(),
        getGestionesConfigApi(),
      ])

      setCarreras(carrerasResponse.data || [])
      setGestiones(gestionesResponse.data || [])
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  async function loadCupos(gestionId) {
    if (!gestionId) {
      setCuposData(null)
      return
    }

    try {
      const response = await getCuposGestionApi(gestionId)
      setCuposData(response.data)
    } catch (loadError) {
      setError(loadError.message)
    }
  }

  useEffect(() => {
    if (canManage) {
      loadBaseData()
    }
  }, [canManage])

  useEffect(() => {
    if (selectedGestionId) {
      loadCupos(selectedGestionId)
    }
  }, [selectedGestionId])

  async function handleSubmit(form) {
    try {
      setSaving(true)
      setError('')

      if (selectedCarrera) {
        await updateCarreraApi(selectedCarrera.id, form)
      } else {
        await createCarreraApi(form)
      }

      setModalOpen(false)
      setSelectedCarrera(null)
      await loadBaseData()

      if (selectedGestionId) {
        await loadCupos(selectedGestionId)
      }
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleEstado(row) {
    try {
      setError('')
      await changeEstadoCarreraApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadBaseData()

      if (selectedGestionId) {
        await loadCupos(selectedGestionId)
      }
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleEdit(row) {
    try {
      setError('')
      const response = await getCarreraDetalleApi(row.id)
      setSelectedCarrera(response.data)
      setModalOpen(true)
    } catch (detailError) {
      setError(detailError.message)
    }
  }

  async function handleGuardarCupos(payload) {
    try {
      setSaving(true)
      setError('')

      const response = await saveCuposGestionApi(selectedGestionId, payload)
      setCuposData(response.data)
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  const columns = [
    { key: 'nombre', label: 'Carrera' },
    { key: 'codigo', label: 'Codigo' },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    {
      key: 'acciones',
      label: 'Accion',
      render: (row) => (
        <div className="actions">
          <Button variant="ghost" size="sm" onClick={() => handleEdit(row)}>
            Editar
          </Button>
          <Button variant="secondary" size="sm" onClick={() => handleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ]

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar carreras y cupos.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Configuracion academica CUP"
        title="Carreras y cupos"
        description="Defina las carreras disponibles y los cupos que se ofreceran en cada gestion del CUP."
        actions={(
          <Button
            onClick={() => {
              setSelectedCarrera(null)
              setModalOpen(true)
            }}
          >
            Nueva carrera
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando carreras y gestiones...</p>
      ) : (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Carreras activas</span>
              <strong>{resumen.carrerasActivas}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Gestiones disponibles</span>
              <strong>{resumen.gestionesDisponibles}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Gestiones cerradas</span>
              <strong>{resumen.gestionesCerradas}</strong>
            </Card>
          </div>

          <div className="grid-two">
            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Resumen de gestiones</h2>
                <p className="page-description">
                  Seleccione una gestion para consultar o definir los cupos por carrera.
                </p>
              </div>

              {gestiones.length === 0 ? (
                <EmptyState
                  title="No existen gestiones disponibles."
                  description="Primero registre una gestion CUP para definir la oferta por carrera."
                />
              ) : (
                <Select
                  label="Gestion CUP"
                  value={selectedGestionId}
                  onChange={(event) => setSelectedGestionId(event.target.value)}
                  options={gestiones.map((gestion) => ({
                    value: gestion.id,
                    label: `${gestion.codigo} - ${gestion.nombre}`,
                  }))}
                />
              )}
            </Card>

            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Estado de la configuracion</h2>
                <p className="page-description">
                  Revise la disponibilidad de la gestion antes de guardar cambios en la oferta por carrera.
                </p>
              </div>

              {cuposData ? (
                <div className="selection-summary">
                  <div className="selection-summary__meta">
                    <Badge tone="info">{cuposData.gestion?.codigo}</Badge>
                    <Badge tone={getEstadoTone(cuposData.gestion?.estado)}>{cuposData.gestion?.estado}</Badge>
                  </div>
                  <strong>{cuposData.gestion?.nombre}</strong>
                  <span className="page-description">
                    {gestionCerrada
                      ? 'La gestion ya fue cerrada y sus cupos quedan como referencia historica.'
                      : 'La gestion se encuentra disponible para registrar o ajustar cupos por carrera.'}
                  </span>
                </div>
              ) : (
                <EmptyState
                  title="Aun no se selecciono una gestion."
                  description="Seleccione una gestion para consultar o definir los cupos por carrera."
                />
              )}
            </Card>
          </div>

          {cuposData ? (
            <Card className="card--padded stack-lg">
              <div className="stack-sm">
                <h2>Cupos por carrera</h2>
                <p className="page-description">
                  Registre los cupos disponibles para cada carrera activa dentro de la gestion seleccionada.
                </p>
              </div>

              {gestionCerrada && (
                <div className="notice notice--warning">
                  La gestion seleccionada esta cerrada. Sus cupos quedan como referencia historica y ya no pueden modificarse.
                </div>
              )}

              <CuposForm
                gestion={cuposData.gestion}
                cupos={cuposData.cupos || []}
                loading={saving}
                disabled={gestionCerrada}
                onSubmit={handleGuardarCupos}
              />
            </Card>
          ) : (
            <EmptyState
              title="Seleccione una gestion para continuar."
              description="Cuando elija una gestion podra consultar y definir los cupos por carrera."
            />
          )}

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Catalogo de carreras</h2>
              <p className="page-description">
                Mantenga actualizada la oferta academica sin perder el historial de configuraciones anteriores.
              </p>
            </div>

            <Table columns={columns} rows={carreras} emptyMessage="No hay carreras registradas." />
          </Card>
        </>
      )}

      <Modal
        open={modalOpen}
        title={selectedCarrera ? 'Editar carrera' : 'Crear carrera'}
        onClose={() => {
          setModalOpen(false)
          setSelectedCarrera(null)
        }}
      >
        <CarreraForm carrera={selectedCarrera} onSubmit={handleSubmit} loading={saving} />
      </Modal>
    </section>
  )
}
