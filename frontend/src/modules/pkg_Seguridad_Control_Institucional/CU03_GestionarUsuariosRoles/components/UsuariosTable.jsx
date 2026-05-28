import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

export default function UsuariosTable({ usuarios, onEdit, onToggleEstado, onBloquear }) {
  function getEstadoTone(estado) {
    if (estado === 'ACTIVO') return 'success'
    if (estado === 'BLOQUEADO') return 'danger'
    return 'neutral'
  }

  const columns = [
    {
      key: 'username',
      label: 'Usuario',
    },
    {
      key: 'persona',
      label: 'Nombre completo',
      render: (row) =>
        `${row.persona?.nombres || ''} ${row.persona?.apellido_paterno || ''} ${row.persona?.apellido_materno || ''}`.trim(),
    },
    {
      key: 'correo',
      label: 'Correo',
      render: (row) => row.persona?.correo || '-',
    },
    {
      key: 'roles',
      label: 'Rol activo',
      render: (row) => {
        const rol = row.roles?.[0]?.nombre || 'Sin rol'
        return <Badge tone="info">{rol}</Badge>
      },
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
          <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
          {row.estado !== 'BLOQUEADO' && (
            <Button variant="danger" size="sm" onClick={() => onBloquear(row)}>
              Bloquear
            </Button>
          )}
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={usuarios} emptyMessage="No hay usuarios registrados." />
}
