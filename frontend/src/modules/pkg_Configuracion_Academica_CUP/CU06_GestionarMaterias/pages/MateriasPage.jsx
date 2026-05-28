import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import Table from '../../../../shared/components/Table'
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
      setError('Seleccione una gestión y una materia activa para asignar.')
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
      label: 'Código',
      render: (row) => row.materia?.codigo || '-',
    },
    {
      key: 'estado',
      label: 'Estado asignación',
      render: (row) => <Badge tone={row.estado === 'ACTIVO' ? 'success' : 'neutral'}>{row.estado}</Badge>,
    },
  ]

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar materias CUP.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Configuración académica CUP"
        title="Materias CUP"
        description="Registro de materias base y asignación a gestiones activas del CUP."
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
          <div className="grid-two">
            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Asignar materia a gestión</h2>
                <p className="page-description">
                  La materia debe estar activa antes de vincularse a la gestión.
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

              <Select
                label="Materia disponible"
                value={selectedMateriaId}
                onChange={(event) => setSelectedMateriaId(event.target.value)}
                options={materiasDisponibles}
                placeholder={selectedGestionId ? 'Seleccione una materia' : 'Primero seleccione una gestión'}
              />

              {gestionCerrada && (
                <div className="notice notice--warning">
                  La gestión seleccionada está cerrada. Ya no es posible asignarle nuevas materias.
                </div>
              )}

              <Button
                onClick={handleAsignar}
                disabled={saving || !selectedGestionId || !selectedMateriaId || gestionCerrada}
              >
                {saving ? 'Asignando...' : 'Asignar materia'}
              </Button>
            </Card>

            <Card className="card--padded stack-md">
              <div className="stack-sm">
                <h2>Materias base esperadas</h2>
                <p className="page-description">
                  El proyecto contempla como referencia Computación, Matemáticas, Inglés y Física.
                </p>
              </div>
              <div className="badge-list">
                <Badge tone="info">Computación</Badge>
                <Badge tone="info">Matemáticas</Badge>
                <Badge tone="info">Inglés</Badge>
                <Badge tone="info">Física</Badge>
              </div>
            </Card>
          </div>

          {asignadasData && (
            <Card className="card--padded stack-lg">
              <div className="stack-sm">
                <h2>Materias asignadas a la gestión</h2>
                <p className="page-description">
                  Gestión seleccionada: {asignadasData.gestion?.codigo} - {asignadasData.gestion?.nombre}
                </p>
              </div>

              <Table
                columns={materiasAsignadasColumns}
                rows={asignadasData.materias || []}
                emptyMessage="No hay materias asignadas para esta gestión."
              />
            </Card>
          )}

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Materias registradas</h2>
              <p className="page-description">
                Puede editar o inactivar materias sin eliminarlas físicamente de la base de datos.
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
