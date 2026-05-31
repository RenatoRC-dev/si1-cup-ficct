import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'
import { getEstadoTone } from '../../../../shared/utils/formatters'

export default function MateriasTable({ materias, onEdit, onToggleEstado }) {
  const columns = [
    { key: 'codigo', label: 'Codigo' },
    { key: 'nombre', label: 'Materia' },
    {
      key: 'gestiones',
      label: 'Gestiones asignadas',
      render: (row) => (
        row.gestiones?.length ? (
          <div className="badge-list">
            {row.gestiones.map((gestion) => (
              <Badge key={gestion.id} tone={getEstadoTone(gestion.estado)}>
                {gestion.codigo}
              </Badge>
            ))}
          </div>
        ) : (
          <span className="page-description">Sin asignacion vigente</span>
        )
      ),
    },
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

  return <Table columns={columns} rows={materias} emptyMessage="No existen materias registradas." />
}
