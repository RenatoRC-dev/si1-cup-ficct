import Badge from '../../../../shared/components/Badge'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  return estado === 'ACTIVO' ? 'success' : 'neutral'
}

export default function TurnosTable({ turnos }) {
  const columns = [
    { key: 'nombre', label: 'Nombre' },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    { key: 'cantidad_bloques', label: 'Bloques registrados' },
  ]

  return <Table columns={columns} rows={turnos} emptyMessage="No hay turnos registrados." />
}
