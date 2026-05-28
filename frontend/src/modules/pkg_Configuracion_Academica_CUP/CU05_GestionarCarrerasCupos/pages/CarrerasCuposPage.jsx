import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import Table from '../../../../shared/components/Table'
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

function getEstadoTone(estado) {
  return estado === 'ACTIVO' ? 'success' : 'neutral'
}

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

  const columns = useMemo(() => ([
    { key: 'codigo', label: 'Código' },
    { key: 'nombre', label: 'Nombre' },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    {
      key: 'acciones',
      label: 'Acciones',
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
  ]), [])

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar carreras y cupos.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Configuración académica CUP"
        title="Carreras y cupos"
        description="Registro de carreras y definición de cupos por gestión CUP."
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
          <div className="grid-two">
            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Gestión para definir cupos</h2>
                <p className="page-description">
                  Seleccione una gestión existente para consultar y guardar cupos por carrera.
                </p>
              </div>

              <Select
                label="Gestión CUP"
                value={selectedGestionId}
                onChange={(event) => setSelectedGestionId(event.target.value)}
                options={gestiones.map((gestion) => ({
                  value: gestion.id,
                  label: `${gestion.codigo} - ${gestion.nombre}`,
                }))}
              />
            </Card>

            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Estado de la selección</h2>
                <p className="page-description">
                  La configuración de cupos usa la columna real <strong>cupo</strong> de la base de datos.
                </p>
              </div>

              {cuposData ? (
                <div className="stack-sm">
                  <Badge tone="info">{cuposData.gestion?.codigo}</Badge>
                  <strong>{cuposData.gestion?.nombre}</strong>
                  <span className="page-description">Estado: {cuposData.gestion?.estado}</span>
                </div>
              ) : (
                <p className="feedback">Seleccione una gestión para continuar.</p>
              )}
            </Card>
          </div>

          {cuposData && (
            <Card className="card--padded stack-lg">
              <div className="stack-sm">
                <h2>Cupos por carrera</h2>
                <p className="page-description">
                  Ingrese valores mayores a 0 para las carreras activas y luego guarde los cambios.
                </p>
              </div>

              {gestionCerrada && (
                <div className="notice notice--warning">
                  La gestión seleccionada está cerrada. Sus cupos quedan como dato histórico y ya no pueden modificarse.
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
          )}

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Carreras registradas</h2>
              <p className="page-description">
                Puede editar el nombre o el código y cambiar su estado sin eliminarlas físicamente.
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
