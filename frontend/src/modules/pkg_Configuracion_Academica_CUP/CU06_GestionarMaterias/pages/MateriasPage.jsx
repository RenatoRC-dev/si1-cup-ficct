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
import MateriaForm from '../components/MateriaForm'
import MateriasTable from '../components/MateriasTable'
import {
  assignMateriaGestionApi,
  changeEstadoMateriaApi,
  createMateriaApi,
  getGestionesMateriaApi,
  getMateriaDetalleApi,
  getMateriasApi,
  getMateriasGestionApi,
  updateMateriaApi,
} from '../services/materiasApi'

const MATERIAS_BASE = ['Computacion', 'Matematicas', 'Ingles', 'Fisica']

export default function MateriasPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [materias, setMaterias] = useState([])
  const [gestiones, setGestiones] = useState([])
  const [selectedGestionId, setSelectedGestionId] = useState('')
  const [selectedMateriaId, setSelectedMateriaId] = useState('')
  const [asignadasData, setAsignadasData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalOpen, setModalOpen] = useState(false)
  const [selectedMateria, setSelectedMateria] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const gestionCerrada = asignadasData?.gestion?.estado === 'CERRADA'
  const resumen = useMemo(() => ({
    activas: materias.filter((item) => item.estado === 'ACTIVO').length,
    inactivas: materias.filter((item) => item.estado === 'INACTIVO').length,
    gestionesDisponibles: gestiones.length,
  }), [gestiones, materias])

  async function loadBaseData() {
    try {
      setLoading(true)
      setError('')

      const [materiasResponse, gestionesResponse] = await Promise.all([
        getMateriasApi(),
        getGestionesMateriaApi(),
      ])

      setMaterias(materiasResponse.data || [])
      setGestiones(gestionesResponse.data || [])
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  async function loadAsignadas(gestionId) {
    if (!gestionId) {
      setAsignadasData(null)
      return
    }

    try {
      const response = await getMateriasGestionApi(gestionId)
      setAsignadasData(response.data)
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
      loadAsignadas(selectedGestionId)
    } else {
      setAsignadasData(null)
    }
  }, [selectedGestionId])

  async function handleSubmit(form) {
    try {
      setSaving(true)
      setError('')

      if (selectedMateria) {
        await updateMateriaApi(selectedMateria.id, form)
      } else {
        await createMateriaApi(form)
      }

      setModalOpen(false)
      setSelectedMateria(null)
      await loadBaseData()

      if (selectedGestionId) {
        await loadAsignadas(selectedGestionId)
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
      await changeEstadoMateriaApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadBaseData()

      if (selectedGestionId) {
        await loadAsignadas(selectedGestionId)
      }
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleEdit(row) {
    try {
      setError('')
      const response = await getMateriaDetalleApi(row.id)
      setSelectedMateria(response.data)
      setModalOpen(true)
    } catch (detailError) {
      setError(detailError.message)
    }
  }

  async function handleAsignar() {
    if (!selectedGestionId || !selectedMateriaId) {
      setError('Seleccione una gestion y una materia activa para continuar.')
      return
    }

    try {
      setSaving(true)
      setError('')

      const response = await assignMateriaGestionApi(selectedGestionId, {
        materia_id: Number(selectedMateriaId),
      })

      setAsignadasData(response.data)
      setSelectedMateriaId('')
      await loadBaseData()
    } catch (assignError) {
      setError(assignError.message)
    } finally {
      setSaving(false)
    }
  }

  const materiasDisponibles = useMemo(() => {
    const asignadasIds = new Set((asignadasData?.materias || []).map((item) => item.materia_id))

    return materias
      .filter((materia) => materia.estado === 'ACTIVO' && !asignadasIds.has(materia.id))
      .map((materia) => ({
        value: materia.id,
        label: `${materia.codigo} - ${materia.nombre}`,
      }))
  }, [materias, asignadasData])

  const materiasAsignadasColumns = [
    {
      key: 'materia',
      label: 'Materia',
      render: (row) => row.materia?.nombre || '-',
    },
    {
      key: 'codigo',
      label: 'Codigo',
      render: (row) => row.materia?.codigo || '-',
    },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
  ]

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar materias CUP.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Configuracion academica CUP"
        title="Materias CUP"
        description="Las materias del CUP se usan para formar grupos, contratar docentes compatibles y registrar evaluaciones."
        actions={(
          <Button
            onClick={() => {
              setSelectedMateria(null)
              setModalOpen(true)
            }}
          >
            Nueva materia
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando materias y gestiones...</p>
      ) : (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Materias activas</span>
              <strong>{resumen.activas}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Materias inactivas</span>
              <strong>{resumen.inactivas}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Gestiones disponibles</span>
              <strong>{resumen.gestionesDisponibles}</strong>
            </Card>
          </div>

          <div className="grid-two">
            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Seleccion de gestion</h2>
                <p className="page-description">
                  Seleccione una gestion para revisar las materias ya disponibles y agregar nuevas asignaciones.
                </p>
              </div>

              {gestiones.length === 0 ? (
                <EmptyState
                  title="No existen gestiones disponibles."
                  description="Primero registre una gestion CUP para organizar la oferta academica."
                />
              ) : (
                <>
                  <Select
                    label="Gestion CUP"
                    value={selectedGestionId}
                    onChange={(event) => setSelectedGestionId(event.target.value)}
                    options={gestiones.map((gestion) => ({
                      value: gestion.id,
                      label: `${gestion.codigo} - ${gestion.nombre}`,
                    }))}
                  />

                  <Select
                    label="Materia disponible"
                    value={selectedMateriaId}
                    onChange={(event) => setSelectedMateriaId(event.target.value)}
                    options={materiasDisponibles}
                    placeholder={selectedGestionId ? 'Seleccione una materia' : 'Primero seleccione una gestion'}
                  />

                  {gestionCerrada ? (
                    <div className="notice notice--warning">
                      La gestion seleccionada esta cerrada. Sus materias se muestran solo como referencia academica.
                    </div>
                  ) : null}

                  <Button
                    onClick={handleAsignar}
                    disabled={saving || !selectedGestionId || !selectedMateriaId || gestionCerrada}
                  >
                    {saving ? 'Asignando...' : 'Asignar materia'}
                  </Button>
                </>
              )}
            </Card>

            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Materias base de referencia</h2>
                <p className="page-description">
                  Estas materias suelen organizar la planificacion inicial del Curso Preuniversitario.
                </p>
              </div>

              <div className="badge-list">
                {MATERIAS_BASE.map((materia) => (
                  <Badge key={materia} tone="info">{materia}</Badge>
                ))}
              </div>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Materias asignadas a la gestion</h2>
              <p className="page-description">
                Revise que la gestion tenga la oferta academica necesaria antes de formar grupos y programar docentes.
              </p>
            </div>

            {asignadasData ? (
              <>
                <div className="selection-summary">
                  <div className="selection-summary__meta">
                    <Badge tone="info">{asignadasData.gestion?.codigo}</Badge>
                    <Badge tone={getEstadoTone(asignadasData.gestion?.estado)}>{asignadasData.gestion?.estado}</Badge>
                  </div>
                  <strong>{asignadasData.gestion?.nombre}</strong>
                </div>

                <Table
                  columns={materiasAsignadasColumns}
                  rows={asignadasData.materias || []}
                  emptyMessage="No existen materias asignadas para esta gestion."
                />
              </>
            ) : (
              <EmptyState
                title="Seleccione una gestion para continuar."
                description="Al elegir una gestion podra revisar y ampliar las materias disponibles para el CUP."
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Catalogo de materias</h2>
              <p className="page-description">
                Mantenga actualizado este catalogo para organizar grupos, contrataciones y futuras evaluaciones.
              </p>
            </div>

            <MateriasTable
              materias={materias}
              onEdit={handleEdit}
              onToggleEstado={handleEstado}
            />
          </Card>
        </>
      )}

      <Modal
        open={modalOpen}
        title={selectedMateria ? 'Editar materia' : 'Crear materia'}
        onClose={() => {
          setModalOpen(false)
          setSelectedMateria(null)
        }}
      >
        <MateriaForm materia={selectedMateria} onSubmit={handleSubmit} loading={saving} />
      </Modal>
    </section>
  )
}
