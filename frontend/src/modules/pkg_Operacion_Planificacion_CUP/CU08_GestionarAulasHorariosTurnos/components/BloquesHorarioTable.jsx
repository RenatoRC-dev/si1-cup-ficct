import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'
import { formatTurnoLabel, getEstadoTone } from '../../../../shared/utils/formatters'

export default function BloquesHorarioTable({ bloques, onEdit, onToggleEstado }) {
  const columns = [
    {
      key: 'turno',
      label: 'Turno',
      render: (row) => formatTurnoLabel(row.turno?.nombre),
    },
    { key: 'nombre', label: 'Nombre' },
    { key: 'hora_inicio', label: 'Hora inicio' },
    { key: 'hora_fin', label: 'Hora fin' },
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
          <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={bloques} emptyMessage="No hay bloques horarios registrados." />
}
