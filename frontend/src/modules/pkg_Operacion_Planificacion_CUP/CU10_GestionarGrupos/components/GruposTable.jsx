import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  return estado === 'ACTIVO' ? 'success' : 'neutral'
}

export default function GruposTable({
  grupos,
  onEdit,
  onMaterias,
  onPostulantes,
  onToggleEstado,
}) {
  const columns = [
    { key: 'codigo', label: 'Codigo' },
    { key: 'nombre', label: 'Grupo' },
    { key: 'gestion', label: 'Gestion', render: (row) => row.gestion?.codigo || '-' },
    {
      key: 'capacidad',
      label: 'Capacidad',
      render: (row) => `${row.cupos_ocupados}/${row.capacidad_maxima}`,
    },
    { key: 'materias', label: 'Materias', render: (row) => row.cantidad_materias },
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
          <Button variant="ghost" size="sm" onClick={() => onMaterias(row)}>
            Materias
          </Button>
          <Button variant="ghost" size="sm" onClick={() => onPostulantes(row)}>
            Postulantes
          </Button>
          <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={grupos} emptyMessage="No existen grupos registrados." />
}
