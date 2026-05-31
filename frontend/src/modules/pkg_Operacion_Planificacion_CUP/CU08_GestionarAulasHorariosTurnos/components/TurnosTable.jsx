import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'
import { formatTurnoLabel, getEstadoTone } from '../../../../shared/utils/formatters'

export default function TurnosTable({ turnos, onToggleEstado }) {
  const columns = [
    {
      key: 'nombre',
      label: 'Nombre',
      render: (row) => formatTurnoLabel(row.nombre),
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
          <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={turnos} emptyMessage="No hay turnos registrados." />
}
