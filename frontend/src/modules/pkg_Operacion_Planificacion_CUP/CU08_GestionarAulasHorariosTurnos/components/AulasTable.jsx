import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  return estado === 'ACTIVO' ? 'success' : 'neutral'
}

export default function AulasTable({ aulas, onEdit, onToggleEstado }) {
  const columns = [
    { key: 'codigo', label: 'Codigo' },
    { key: 'capacidad', label: 'Capacidad' },
    { key: 'piso', label: 'Piso' },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    {
      key: 'asignaciones_activas',
      label: 'Asignaciones activas',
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

  return <Table columns={columns} rows={aulas} emptyMessage="No hay aulas registradas." />
}
