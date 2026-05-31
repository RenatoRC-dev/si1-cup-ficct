import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import DocenteContratacionForm from '../components/DocenteContratacionForm'
import DocenteForm from '../components/DocenteForm'
import DocentePerfilAcademicoForm from '../components/DocentePerfilAcademicoForm'
import DocentesTable from '../components/DocentesTable'
import {
  changeEstadoDocenteApi,
  createDocenteApi,
  getDocenteDetalleApi,
  getDocentesApi,
  getDocentesCatalogosApi,
  saveContratacionApi,
  savePerfilAcademicoApi,
  updateDocenteApi,
} from '../services/docentesApi'

export default function DocentesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [docentes, setDocentes] = useState([])
  const [catalogos, setCatalogos] = useState({
    materias: [],
    gestiones: [],
    especialidades: [],
  })
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalMode, setModalMode] = useState('')
  const [selectedDocente, setSelectedDocente] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  async function loadBaseData() {
    try {
      setLoading(true)
      setError('')

      const [docentesResponse, catalogosResponse] = await Promise.all([
        getDocentesApi(),
        getDocentesCatalogosApi(),
      ])

      setDocentes(docentesResponse.data || [])
      setCatalogos(catalogosResponse.data || { materias: [], gestiones: [], especialidades: [] })
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canManage) {
      loadBaseData()
    }
  }, [canManage])

  async function openDocenteModal(mode, docente = null) {
    try {
      setError('')
      setModalMode(mode)

      if (!docente) {
        setSelectedDocente(null)
        return
      }

      const response = await getDocenteDetalleApi(docente.id)
      setSelectedDocente(response.data)
    } catch (detailError) {
      setError(detailError.message)
      setModalMode('')
    }
  }

  async function handleSubmitDocente(form) {
    try {
      setSaving(true)
      setError('')

      if (selectedDocente && modalMode === 'edit') {
        await updateDocenteApi(selectedDocente.id, form)
      } else {
        await createDocenteApi(form)
      }

      setModalMode('')
      setSelectedDocente(null)
      await loadBaseData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleGuardarPerfil(form) {
    try {
      setSaving(true)
      setError('')

      await savePerfilAcademicoApi(selectedDocente.id, form)
      setModalMode('')
      setSelectedDocente(null)
      await loadBaseData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleGuardarContratacion(form) {
    try {
      setSaving(true)
      setError('')

      await saveContratacionApi(selectedDocente.id, form)
      setModalMode('')
      setSelectedDocente(null)
      await loadBaseData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleEstado(row) {
    try {
      setError('')
      await changeEstadoDocenteApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadBaseData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  const resumen = useMemo(() => {
    const activos = docentes.filter((docente) => docente.estado === 'ACTIVO').length
    const inactivos = docentes.filter((docente) => docente.estado === 'INACTIVO').length
    const contratados = docentes.filter((docente) => docente.cantidad_contrataciones > 0).length

    return { activos, inactivos, contratados }
  }, [docentes])

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar docentes.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Docentes"
        description="Registro base de docentes, perfil academico y contratacion por gestion."
        actions={(
          <Button onClick={() => openDocenteModal('create')}>
            Nuevo docente
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando docentes y catalogos...</p>
      ) : (
        <>
          <div className="grid-three">
            <Card className="card--padded stack-sm">
              <h2>Docentes activos</h2>
              <strong>{resumen.activos}</strong>
              <p className="page-description">Disponibles para nuevas contrataciones.</p>
            </Card>
            <Card className="card--padded stack-sm">
              <h2>Docentes inactivos</h2>
              <strong>{resumen.inactivos}</strong>
              <p className="page-description">Se conservan para referencia institucional y seguimiento academico.</p>
            </Card>
            <Card className="card--padded stack-sm">
              <h2>Con contrataciones</h2>
              <strong>{resumen.contratados}</strong>
              <p className="page-description">Ya vinculados al menos a una gestion CUP.</p>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Docentes registrados</h2>
              <p className="page-description">
                Desde aqui puede editar datos, actualizar el perfil academico y registrar contrataciones.
              </p>
            </div>

            {docentes.length ? (
              <DocentesTable
                docentes={docentes}
                onEdit={(row) => openDocenteModal('edit', row)}
                onPerfil={(row) => openDocenteModal('perfil', row)}
                onContratacion={(row) => openDocenteModal('contratacion', row)}
                onToggleEstado={handleEstado}
              />
            ) : (
              <EmptyState
                title="No existen docentes registrados."
                description="Registre al primer docente para comenzar la planificacion academica del CUP."
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Catalogos disponibles</h2>
              <p className="page-description">Estos catalogos se usan para el perfil academico y la contratacion.</p>
            </div>

            {(catalogos.especialidades.length || catalogos.materias.length || catalogos.gestiones.length) ? (
              <div className="grid-three">
                <div className="stack-sm">
                  <strong>Especialidades</strong>
                  <div className="badge-list">
                    {catalogos.especialidades.map((item) => (
                      <Badge key={item.id} tone="info">{item.nombre}</Badge>
                    ))}
                  </div>
                </div>

                <div className="stack-sm">
                  <strong>Materias activas</strong>
                  <div className="badge-list">
                    {catalogos.materias.map((item) => (
                      <Badge key={item.id} tone="info">{item.codigo}</Badge>
                    ))}
                  </div>
                </div>

                <div className="stack-sm">
                  <strong>Gestiones disponibles</strong>
                  <div className="badge-list">
                    {catalogos.gestiones.map((item) => (
                      <Badge key={item.id} tone="info">{item.codigo}</Badge>
                    ))}
                  </div>
                </div>
              </div>
            ) : (
              <EmptyState
                title="No existen catalogos disponibles."
                description="Registre materias, especialidades y gestiones para completar el perfil academico y la contratacion."
              />
            )}
          </Card>
        </>
      )}

      <Modal
        open={modalMode === 'create' || modalMode === 'edit'}
        title={modalMode === 'edit' ? 'Editar docente' : 'Registrar docente'}
        onClose={() => {
          setModalMode('')
          setSelectedDocente(null)
        }}
      >
        <DocenteForm docente={selectedDocente} onSubmit={handleSubmitDocente} loading={saving} />
      </Modal>

      <Modal
        open={modalMode === 'perfil' && Boolean(selectedDocente)}
        title="Perfil academico del docente"
        onClose={() => {
          setModalMode('')
          setSelectedDocente(null)
        }}
        size="lg"
      >
        <DocentePerfilAcademicoForm
          docente={selectedDocente}
          especialidades={catalogos.especialidades}
          materias={catalogos.materias}
          onSubmit={handleGuardarPerfil}
          loading={saving}
        />
      </Modal>

      <Modal
        open={modalMode === 'contratacion' && Boolean(selectedDocente)}
        title="Contratacion por gestion"
        onClose={() => {
          setModalMode('')
          setSelectedDocente(null)
        }}
      >
        <DocenteContratacionForm
          docente={selectedDocente}
          gestiones={catalogos.gestiones}
          onSubmit={handleGuardarContratacion}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
