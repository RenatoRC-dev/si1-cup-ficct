import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  return estado === 'ACTIVO' ? 'success' : 'neutral'
}

export default function AsignacionesTable({
  asignaciones,
  onEdit,
  onToggleEstado,
  onVerHorarioDocente,
  onVerGrupo,
}) {
  const columns = [
    { key: 'grupo', label: 'Grupo', render: (row) => row.grupo?.codigo || '-' },
    { key: 'materia', label: 'Materia', render: (row) => row.materia?.codigo || '-' },
    { key: 'docente', label: 'Docente', render: (row) => row.docente?.nombre_completo || '-' },
    { key: 'aula', label: 'Aula', render: (row) => row.aula?.codigo || '-' },
    {
      key: 'horario',
      label: 'Horario',
      render: (row) => `${row.dia_semana_nombre} / ${row.bloque_horario?.hora_inicio || '-'}-${row.bloque_horario?.hora_fin || '-'}`,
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
          <Button variant="ghost" size="sm" onClick={() => onEdit(row)}>
            Editar
          </Button>
          <Button variant="ghost" size="sm" onClick={() => onVerHorarioDocente(row)}>
            Horario docente
          </Button>
          <Button variant="ghost" size="sm" onClick={() => onVerGrupo(row)}>
            Grupo
          </Button>
          <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={asignaciones} emptyMessage="No hay asignaciones academicas registradas." />
}
