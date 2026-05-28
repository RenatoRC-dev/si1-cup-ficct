import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  return estado === 'ACTIVO' ? 'success' : 'neutral'
}

export default function DocentesTable({
  docentes,
  onEdit,
  onPerfil,
  onContratacion,
  onToggleEstado,
}) {
  const columns = [
    { key: 'codigo_docente', label: 'Codigo' },
    { key: 'nombre_completo', label: 'Docente' },
    {
      key: 'ci',
      label: 'CI',
      render: (row) => row.persona?.ci || '-',
    },
    {
      key: 'correo',
      label: 'Correo',
      render: (row) => row.persona?.correo || '-',
    },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    {
      key: 'perfil',
      label: 'Perfil',
      render: (row) => `${row.cantidad_especialidades} esp. / ${row.cantidad_materias_compatibles} mat.`,
    },
    {
      key: 'acciones',
      label: 'Acciones',
      render: (row) => (
        <div className="actions">
          <Button variant="ghost" size="sm" onClick={() => onEdit(row)}>
            Editar
          </Button>
          <Button variant="ghost" size="sm" onClick={() => onPerfil(row)}>
            Perfil
          </Button>
          <Button
            variant="ghost"
            size="sm"
            onClick={() => onContratacion(row)}
            disabled={row.estado !== 'ACTIVO'}
            title={row.estado !== 'ACTIVO' ? 'Solo se puede contratar docentes activos.' : 'Registrar contratacion'}
          >
            Contratar
          </Button>
          <Button variant="secondary" size="sm" onClick={() => onToggleEstado(row)}>
            {row.estado === 'ACTIVO' ? 'Inactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={docentes} emptyMessage="No hay docentes registrados." />
}
