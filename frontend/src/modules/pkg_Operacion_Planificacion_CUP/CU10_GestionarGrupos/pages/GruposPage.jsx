import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import Select from '../../../../shared/components/Select'
import GrupoForm from '../components/GrupoForm'
import GrupoMateriasForm from '../components/GrupoMateriasForm'
import GruposTable from '../components/GruposTable'
import PostulantesGrupoPanel from '../components/PostulantesGrupoPanel'
import {
  asignarMateriasGrupoApi,
  asignarPostulantesGrupoApi,
  calcularGruposApi,
  changeEstadoGrupoApi,
  createGrupoApi,
  getGrupoDetalleApi,
  getGruposApi,
  getGruposCatalogosApi,
  updateGrupoApi,
} from '../services/gruposApi'

export default function GruposPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [grupos, setGrupos] = useState([])
  const [catalogos, setCatalogos] = useState({
    gestiones: [],
    materias_gestion: [],
    postulantes_habilitados: [],
  })
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalMode, setModalMode] = useState('')
  const [selectedGrupo, setSelectedGrupo] = useState(null)
  const [selectedGestionCalculoId, setSelectedGestionCalculoId] = useState('')
  const [calculo, setCalculo] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')
  const resumen = useMemo(() => ({
    activos: grupos.filter((item) => item.estado === 'ACTIVO').length,
    conMaterias: grupos.filter((item) => item.cantidad_materias > 0).length,
    conPostulantes: grupos.filter((item) => item.cupos_ocupados > 0).length,
  }), [grupos])

  async function loadData() {
    try {
      setLoading(true)
      setError('')
      const [gruposResponse, catalogosResponse] = await Promise.all([
        getGruposApi(),
        getGruposCatalogosApi(),
      ])
      setGrupos(gruposResponse.data || [])
      setCatalogos(catalogosResponse.data || {
        gestiones: [],
        materias_gestion: [],
        postulantes_habilitados: [],
      })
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

  async function openModal(mode, grupo = null) {
    try {
      setError('')
      setModalMode(mode)

      if (!grupo) {
        setSelectedGrupo(null)
        return
      }

      const response = await getGrupoDetalleApi(grupo.id)
      setSelectedGrupo(response.data)
    } catch (detailError) {
      setError(detailError.message)
      setModalMode('')
    }
  }

  async function handleSaveGrupo(form) {
    try {
      setSaving(true)
      setError('')

      if (modalMode === 'edit' && selectedGrupo) {
        await updateGrupoApi(selectedGrupo.id, form)
      } else {
        await createGrupoApi(form)
      }

      setModalMode('')
      setSelectedGrupo(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleSaveMaterias(form) {
    try {
      setSaving(true)
      setError('')
      await asignarMateriasGrupoApi(selectedGrupo.id, form)
      setModalMode('')
      setSelectedGrupo(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleSavePostulantes(form) {
    try {
      setSaving(true)
      setError('')
      await asignarPostulantesGrupoApi(selectedGrupo.id, form)
      setModalMode('')
      setSelectedGrupo(null)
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
      await changeEstadoGrupoApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleCalcular() {
    if (!selectedGestionCalculoId) {
      setError('Seleccione una gestion para calcular grupos.')
      return
    }

    try {
      setError('')
      const response = await calcularGruposApi({ gestion_id: Number(selectedGestionCalculoId) })
      setCalculo(response.data)
    } catch (calcError) {
      setError(calcError.message)
    }
  }

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar grupos CUP.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Grupos CUP"
        description="Organice grupos por gestion, relacione materias y distribuya postulantes habilitados."
        actions={<Button onClick={() => openModal('create')}>Nuevo grupo</Button>}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando grupos...</p>
      ) : (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Grupos activos</span>
              <strong>{resumen.activos}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Grupos con materias</span>
              <strong>{resumen.conMaterias}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Grupos con postulantes</span>
              <strong>{resumen.conPostulantes}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Calculo de grupos requeridos</h2>
              <p className="page-description">
                Este apoyo permite estimar cuantos grupos necesita una gestion segun los postulantes habilitados.
              </p>
            </div>

            {catalogos.gestiones.length ? (
              <div className="grid-two">
                <Select
                  label="Gestion CUP"
                  value={selectedGestionCalculoId}
                  onChange={(event) => setSelectedGestionCalculoId(event.target.value)}
                  options={catalogos.gestiones.map((gestion) => ({
                    value: gestion.id,
                    label: `${gestion.codigo} - ${gestion.nombre}`,
                  }))}
                />
                <div className="stack-sm">
                  <span className="field__label">Accion</span>
                  <Button onClick={handleCalcular}>Calcular grupos</Button>
                </div>
              </div>
            ) : (
              <EmptyState
                title="No existen gestiones disponibles."
                description="Primero registre una gestion CUP para estimar la cantidad de grupos necesarios."
              />
            )}

            {calculo ? (
              <div className="inline-summary">
                <div className="stack-xs">
                  <strong>{calculo.gestion.codigo}</strong>
                  <span className="page-description">{calculo.cantidad_postulantes} postulantes habilitados</span>
                </div>
                <strong>{calculo.grupos_requeridos} grupos sugeridos</strong>
              </div>
            ) : null}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Grupos registrados</h2>
              <p className="page-description">
                Primero registre gestiones, materias y postulantes habilitados para completar la organizacion academica.
              </p>
            </div>

            {grupos.length ? (
              <GruposTable
                grupos={grupos}
                onEdit={(row) => openModal('edit', row)}
                onMaterias={(row) => openModal('materias', row)}
                onPostulantes={(row) => openModal('postulantes', row)}
                onToggleEstado={handleEstado}
              />
            ) : (
              <EmptyState
                title="No existen grupos registrados."
                description="Primero registre gestiones, materias y postulantes habilitados."
              />
            )}
          </Card>
        </>
      )}

      <Modal
        open={modalMode === 'create' || modalMode === 'edit'}
        title={modalMode === 'edit' ? 'Editar grupo' : 'Registrar grupo'}
        onClose={() => {
          setModalMode('')
          setSelectedGrupo(null)
        }}
      >
        <GrupoForm
          grupo={selectedGrupo}
          gestiones={catalogos.gestiones}
          onSubmit={handleSaveGrupo}
          loading={saving}
        />
      </Modal>

      <Modal
        open={modalMode === 'materias' && Boolean(selectedGrupo)}
        title="Materias del grupo"
        onClose={() => {
          setModalMode('')
          setSelectedGrupo(null)
        }}
      >
        <GrupoMateriasForm
          grupo={selectedGrupo}
          materiasGestion={catalogos.materias_gestion}
          onSubmit={handleSaveMaterias}
          loading={saving}
        />
      </Modal>

      <Modal
        open={modalMode === 'postulantes' && Boolean(selectedGrupo)}
        title="Postulantes del grupo"
        onClose={() => {
          setModalMode('')
          setSelectedGrupo(null)
        }}
        size="lg"
      >
        <PostulantesGrupoPanel
          grupo={selectedGrupo}
          postulantes={catalogos.postulantes_habilitados}
          onSubmit={handleSavePostulantes}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
