import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'
import { formatTurnoLabel, getEstadoTone } from '../../../../shared/utils/formatters'

export default function AsignacionesTable({
  asignaciones,
  onEdit,
  onToggleEstado,
  onVerHorarioDocente,
  onVerGrupo,
  allowEdit = true,
  allowEstado = true,
  allowGrupo = true,
  allowHorario = true,
}) {
  const columns = [
    { key: 'grupo', label: 'Grupo', render: (row) => row.grupo?.codigo || '-' },
    { key: 'materia', label: 'Materia', render: (row) => row.materia?.nombre || '-' },
    { key: 'docente', label: 'Docente contratado', render: (row) => row.docente?.nombre_completo || '-' },
    { key: 'aula', label: 'Aula', render: (row) => row.aula?.codigo || '-' },
    {
      key: 'bloque',
      label: 'Bloque horario',
      render: (row) => (
        `${formatTurnoLabel(row.bloque_horario?.turno?.nombre)} - ${row.bloque_horario?.nombre || '-'} ${row.bloque_horario?.hora_inicio || '-'}-${row.bloque_horario?.hora_fin || '-'}`
      ),
    },
    { key: 'dia_semana_nombre', label: 'Dia de la semana' },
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
          {allowEdit ? (
            <Button variant="ghost" size="sm" onClick={() => onEdit(row)}>
              Editar
            </Button>
          ) : null}
          {allowHorario ? (
            <Button variant="ghost" size="sm" onClick={() => onVerHorarioDocente(row)}>
              Horario docente
            </Button>
          ) : null}
          {allowGrupo ? (
            <Button variant="ghost" size="sm" onClick={() => onVerGrupo(row)}>
              Ver grupo
            </Button>
          ) : null}
          {allowEstado ? (
            <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
              {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
            </Button>
          ) : null}
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={asignaciones} emptyMessage="No existen asignaciones academicas registradas." />
}
