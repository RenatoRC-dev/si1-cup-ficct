import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import Table from '../../../../shared/components/Table'
import { getEstadoTone } from '../../../../shared/utils/formatters'
import LocalidadForm from '../components/LocalidadForm'
import {
  changeEstadoLocalidadApi,
  createLocalidadApi,
  getLocalidadesApi,
  getLocalidadesCatalogosApi,
  updateLocalidadApi,
} from '../services/localidadesApi'

export default function LocalidadesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [localidades, setLocalidades] = useState([])
  const [catalogos, setCatalogos] = useState({ clasificaciones: [] })
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalOpen, setModalOpen] = useState(false)
  const [selectedLocalidad, setSelectedLocalidad] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      const [localidadesResponse, catalogosResponse] = await Promise.all([
        getLocalidadesApi(),
        getLocalidadesCatalogosApi(),
      ])

      setLocalidades(localidadesResponse.data || [])
      setCatalogos(catalogosResponse.data || { clasificaciones: [] })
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

  async function handleSubmit(form) {
    try {
      setSaving(true)
      setError('')

      if (selectedLocalidad) {
        await updateLocalidadApi(selectedLocalidad.id, form)
      } else {
        await createLocalidadApi(form)
      }

      setModalOpen(false)
      setSelectedLocalidad(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleEstado(row) {
    try {
      setError('')
      await changeEstadoLocalidadApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  const resumen = useMemo(() => ({
    activas: localidades.filter((item) => item.estado === 'ACTIVO').length,
    inactivas: localidades.filter((item) => item.estado === 'INACTIVO').length,
    clasificaciones: (catalogos.clasificaciones || []).filter((item) => item.estado === 'ACTIVO').length,
  }), [catalogos.clasificaciones, localidades])

  const columns = [
    { key: 'nombre', label: 'Localidad' },
    {
      key: 'clasificacion',
      label: 'Clasificacion',
      render: (row) => row.clasificacion_localidad?.nombre || '-',
    },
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
          <Button
            variant="ghost"
            size="sm"
            onClick={() => {
              setSelectedLocalidad(row)
              setModalOpen(true)
            }}
          >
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
    return <p className="feedback feedback--error">No tiene permisos para gestionar localidades.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Configuracion academica CUP"
        title="Localidades y clasificacion"
        description="Este catalogo permite clasificar la procedencia de los postulantes para futuros reportes academicos."
        actions={(
          <Button
            onClick={() => {
              setSelectedLocalidad(null)
              setModalOpen(true)
            }}
          >
            Nueva localidad
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando localidades...</p>
      ) : (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Localidades activas</span>
              <strong>{resumen.activas}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Localidades inactivas</span>
              <strong>{resumen.inactivas}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Clasificaciones vigentes</span>
              <strong>{resumen.clasificaciones}</strong>
            </Card>
          </div>

          <div className="grid-two">
            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Clasificaciones disponibles</h2>
                <p className="page-description">
                  Las clasificaciones orientan la procedencia general de cada postulante.
                </p>
              </div>

              <div className="stack-sm">
                {(catalogos.clasificaciones || []).map((item) => (
                  <div key={item.id} className="inline-summary">
                    <div className="stack-xs">
                      <strong>{item.nombre}</strong>
                      <span className="page-description">
                        {item.cantidad_localidades} localidades registradas
                      </span>
                    </div>
                    <Badge tone={getEstadoTone(item.estado)}>{item.estado}</Badge>
                  </div>
                ))}
              </div>
            </Card>

            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Uso del catalogo</h2>
                <p className="page-description">
                  Mantenga actualizada la procedencia para apoyar reportes institucionales y seguimiento por origen.
                </p>
              </div>

              <div className="stack-sm">
                <div className="inline-summary">
                  <span>Clasificaciones recomendadas</span>
                  <div className="badge-list">
                    <Badge tone="info">CIUDAD</Badge>
                    <Badge tone="info">PROVINCIA</Badge>
                  </div>
                </div>
                <div className="inline-summary">
                  <span>Postulantes asociados</span>
                  <strong>{localidades.reduce((total, item) => total + (item.cantidad_postulantes || 0), 0)}</strong>
                </div>
              </div>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Localidades registradas</h2>
              <p className="page-description">
                Revise la clasificacion, el estado y la disponibilidad del catalogo antes de abrir nuevas gestiones.
              </p>
            </div>

            {localidades.length === 0 ? (
              <EmptyState
                title="No existen localidades registradas."
                description="Registre la primera localidad para ordenar la procedencia de los postulantes."
              />
            ) : (
              <Table columns={columns} rows={localidades} emptyMessage="No existen localidades registradas." />
            )}
          </Card>
        </>
      )}

      <Modal
        open={modalOpen}
        title={selectedLocalidad ? 'Editar localidad' : 'Registrar localidad'}
        onClose={() => {
          setModalOpen(false)
          setSelectedLocalidad(null)
        }}
      >
        <LocalidadForm
          localidad={selectedLocalidad}
          clasificaciones={catalogos.clasificaciones || []}
          onSubmit={handleSubmit}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
