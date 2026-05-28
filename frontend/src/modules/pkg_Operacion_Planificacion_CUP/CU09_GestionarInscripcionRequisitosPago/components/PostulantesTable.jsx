import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  if (estado === 'HABILITADO') return 'success'
  if (estado === 'OBSERVADO') return 'warning'
  if (estado === 'RECHAZADO') return 'danger'
  return 'neutral'
}

export default function PostulantesTable({
  postulantes,
  onEdit,
  onRequisitos,
  onPago,
  onHabilitar,
}) {
  const columns = [
    { key: 'codigo_registro', label: 'Codigo', render: (row) => row.codigo_registro || 'Pendiente' },
    { key: 'nombre_completo', label: 'Postulante' },
    { key: 'gestion', label: 'Gestion', render: (row) => row.gestion?.codigo || '-' },
    {
      key: 'estado',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado)}>{row.estado}</Badge>,
    },
    {
      key: 'pago',
      label: 'Pago',
      render: (row) => <Badge tone={row.tiene_pago_confirmado ? 'success' : 'neutral'}>{row.tiene_pago_confirmado ? 'Confirmado' : 'Pendiente'}</Badge>,
    },
    {
      key: 'requisitos',
      label: 'Requisitos',
      render: (row) => <Badge tone={row.requisitos_obligatorios_validos ? 'success' : 'warning'}>{row.requisitos_obligatorios_validos ? 'Validos' : 'Pendientes'}</Badge>,
    },
    {
      key: 'acciones',
      label: 'Acciones',
      render: (row) => (
        <div className="actions">
          <Button variant="ghost" size="sm" onClick={() => onEdit(row)}>
            Editar
          </Button>
          <Button variant="ghost" size="sm" onClick={() => onRequisitos(row)}>
            Requisitos
          </Button>
          <Button variant="ghost" size="sm" onClick={() => onPago(row)}>
            Pago
          </Button>
          <Button
            variant="secondary"
            size="sm"
            onClick={() => onHabilitar(row)}
            disabled={row.estado === 'HABILITADO'}
          >
            Habilitar
          </Button>
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={postulantes} emptyMessage="No hay postulantes registrados." />
}
