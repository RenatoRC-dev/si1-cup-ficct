import { useEffect, useMemo, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'
import Modal from '../../../../shared/components/Modal'
import PageHeader from '../../../../shared/components/PageHeader'
import AulaForm from '../components/AulaForm'
import AulasTable from '../components/AulasTable'
import BloqueHorarioForm from '../components/BloqueHorarioForm'
import BloquesHorarioTable from '../components/BloquesHorarioTable'
import TurnoForm from '../components/TurnoForm'
import TurnosTable from '../components/TurnosTable'
import {
  changeEstadoAulaApi,
  changeEstadoBloqueHorarioApi,
  changeEstadoTurnoApi,
  createAulaApi,
  createBloqueHorarioApi,
  createTurnoApi,
  getDisponibilidadAulasHorariosApi,
  getRecursosAulasHorariosApi,
  updateAulaApi,
  updateBloqueHorarioApi,
} from '../services/aulasHorariosApi'
import { formatTurnoLabel } from '../../../../shared/utils/formatters'

export default function AulasHorariosPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [resources, setResources] = useState({
    aulas: [],
    turnos: [],
    bloques_horarios: [],
  })
  const [disponibilidad, setDisponibilidad] = useState(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalMode, setModalMode] = useState('')
  const [selectedAula, setSelectedAula] = useState(null)
  const [selectedBloque, setSelectedBloque] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      const [resourcesResponse, disponibilidadResponse] = await Promise.all([
        getRecursosAulasHorariosApi(),
        getDisponibilidadAulasHorariosApi(),
      ])

      setResources(resourcesResponse.data || { aulas: [], turnos: [], bloques_horarios: [] })
      setDisponibilidad(disponibilidadResponse.data || null)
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

  async function handleGuardarAula(form) {
    try {
      setSaving(true)
      setError('')

      if (modalMode === 'edit-aula') {
        await updateAulaApi(selectedAula.id, form)
      } else {
        await createAulaApi(form)
      }

      setModalMode('')
      setSelectedAula(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleGuardarTurno(form) {
    try {
      setSaving(true)
      setError('')
      await createTurnoApi(form)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleGuardarBloque(form) {
    try {
      setSaving(true)
      setError('')

      if (modalMode === 'edit-bloque') {
        await updateBloqueHorarioApi(selectedBloque.id, form)
      } else {
        await createBloqueHorarioApi(form)
      }

      setModalMode('')
      setSelectedBloque(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleEstadoAula(row) {
    try {
      setError('')
      await changeEstadoAulaApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleEstadoBloque(row) {
    try {
      setError('')
      await changeEstadoBloqueHorarioApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  async function handleEstadoTurno(row) {
    try {
      setError('')
      await changeEstadoTurnoApi(row.id, row.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  const resumen = useMemo(() => disponibilidad?.resumen || {
    aulas_activas: 0,
    turnos_activos: 0,
    bloques_activos: 0,
    asignaciones_activas: 0,
  }, [disponibilidad])

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar aulas, horarios y turnos.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Operacion y planificacion CUP"
        title="Aulas, horarios y turnos"
        description="Administre aulas, turnos y bloques horarios para organizar la planificacion academica del CUP."
        actions={(
          <>
            <Button
              variant="secondary"
              onClick={() => {
                setSelectedAula(null)
                setModalMode('create-aula')
              }}
            >
              Nueva aula
            </Button>
            <Button
              onClick={() => {
                setSelectedBloque(null)
                setModalMode('create-bloque')
              }}
            >
              Nuevo bloque
            </Button>
          </>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando recursos operativos...</p>
      ) : (
        <>
          <div className="summary-grid">
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Aulas activas</span>
              <strong>{resumen.aulas_activas}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Turnos activos</span>
              <strong>{resumen.turnos_activos}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Bloques activos</span>
              <strong>{resumen.bloques_activos}</strong>
            </Card>
            <Card className="card--padded summary-card stack-sm">
              <span className="summary-card__label">Asignaciones activas</span>
              <strong>{resumen.asignaciones_activas}</strong>
            </Card>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Uso de los bloques horarios</h2>
              <p className="page-description">
                Los bloques horarios representan franjas de tiempo reutilizables. El dia especifico se define al crear una asignacion academica.
              </p>
            </div>
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Aulas</h2>
              <p className="page-description">
                Registre la infraestructura disponible para programar grupos y asignaciones academicas.
              </p>
            </div>
            {(resources.aulas || []).length === 0 ? (
              <EmptyState
                title="No existen aulas registradas."
                description="Registre aulas activas para continuar con la planificacion academica."
              />
            ) : (
              <AulasTable
                aulas={resources.aulas || []}
                onEdit={(row) => {
                  setSelectedAula(row)
                  setModalMode('edit-aula')
                }}
                onToggleEstado={handleEstadoAula}
              />
            )}
          </Card>

          <div className="grid-two">
            <Card className="card--padded stack-lg">
              <div className="stack-sm">
                <h2>Turnos</h2>
                <p className="page-description">
                  Use los tres turnos institucionales para ordenar los bloques y mantener horarios consistentes.
                </p>
              </div>
              <TurnosTable turnos={resources.turnos || []} onToggleEstado={handleEstadoTurno} />
            </Card>
            <div className="stack-lg">
              <TurnoForm onSubmit={handleGuardarTurno} loading={saving} />
              <Card className="card--padded stack-lg">
                <div className="stack-sm">
                  <h2>Turnos disponibles</h2>
                  <p className="page-description">
                    Mantenga visibles solo los turnos que se usaran en la gestion actual.
                  </p>
                </div>
                <div className="stack-sm">
                  <div className="inline-summary">
                    <span>Manana</span>
                    <Badge tone="info">MANANA</Badge>
                  </div>
                  <div className="inline-summary">
                    <span>Tarde</span>
                    <Badge tone="info">TARDE</Badge>
                  </div>
                  <div className="inline-summary">
                    <span>Noche</span>
                    <Badge tone="info">NOCHE</Badge>
                  </div>
                </div>
              </Card>
            </div>
          </div>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Bloques horarios</h2>
              <p className="page-description">
                Cada bloque debe pertenecer a un turno activo y respetar un rango horario valido dentro del mismo turno.
              </p>
            </div>
            {(resources.bloques_horarios || []).length === 0 ? (
              <EmptyState
                title="No existen bloques horarios registrados."
                description="Registre primero turnos activos y luego las franjas horarias que se usaran en las asignaciones."
              />
            ) : (
              <BloquesHorarioTable
                bloques={resources.bloques_horarios || []}
                onEdit={(row) => {
                  setSelectedBloque(row)
                  setModalMode('edit-bloque')
                }}
                onToggleEstado={handleEstadoBloque}
              />
            )}
          </Card>

          <Card className="card--padded stack-lg">
            <div className="stack-sm">
              <h2>Disponibilidad base</h2>
              <p className="page-description">
                Revise la oferta de turnos y bloques antes de asignar docentes, aulas y grupos.
              </p>
            </div>

            <div className="grid-two">
              <div className="stack-sm">
                <strong>Gestiones vigentes</strong>
                <div className="badge-list">
                  {(disponibilidad?.gestiones_vigentes || []).map((gestion) => (
                    <Badge key={gestion.id} tone="info">{gestion.codigo}</Badge>
                  ))}
                </div>
              </div>

              <div className="stack-sm">
                <strong>Asignaciones activas detectadas</strong>
                <p className="feedback">{resumen.asignaciones_activas}</p>
              </div>
            </div>

            <div className="grid-three">
              {Object.entries(disponibilidad?.bloques_por_turno || {}).map(([turno, bloques]) => (
                <Card key={turno} className="card--soft card--padded stack-sm">
                  <strong>{formatTurnoLabel(turno)}</strong>
                  {(bloques || []).map((bloque) => (
                    <span key={bloque.id}>{bloque.nombre}: {bloque.hora_inicio} - {bloque.hora_fin}</span>
                  ))}
                </Card>
              ))}
            </div>
          </Card>
        </>
      )}

      <Modal
        open={modalMode === 'create-aula' || modalMode === 'edit-aula'}
        title={modalMode === 'edit-aula' ? 'Editar aula' : 'Registrar aula'}
        onClose={() => {
          setModalMode('')
          setSelectedAula(null)
        }}
      >
        <AulaForm aula={selectedAula} onSubmit={handleGuardarAula} loading={saving} />
      </Modal>

      <Modal
        open={modalMode === 'create-bloque' || modalMode === 'edit-bloque'}
        title={modalMode === 'edit-bloque' ? 'Editar bloque horario' : 'Registrar bloque horario'}
        onClose={() => {
          setModalMode('')
          setSelectedBloque(null)
        }}
      >
        <BloqueHorarioForm
          bloque={selectedBloque}
          turnos={(resources.turnos || []).filter((turno) => turno.estado === 'ACTIVO')}
          onSubmit={handleGuardarBloque}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
