import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

export default function BitacoraTable({ registros, onShowDetail }) {
  function getActionTone(accion) {
    if (accion === 'LOGIN' || accion === 'CONSULTAR') return 'info'
    if (accion === 'BLOQUEAR_USUARIO') return 'danger'
    if (accion === 'RECUPERAR_PASSWORD' || accion === 'CAMBIAR_PASSWORD') return 'amber'
    return 'neutral'
  }

  const columns = [
    {
      key: 'creado_en',
      label: 'Fecha',
      render: (row) => (row.creado_en ? new Date(row.creado_en).toLocaleString() : '-'),
    },
    {
      key: 'responsable',
      label: 'Responsable',
      render: (row) => row.responsable?.username || 'Sistema',
    },
    {
      key: 'accion',
      label: 'Acción',
      render: (row) => (
        <Badge tone={getActionTone(row.accion_mostrada)}>
          {row.accion_mostrada}
        </Badge>
      ),
    },
    {
      key: 'modulo',
      label: 'Modulo',
    },
    {
      key: 'descripcion',
      label: 'Descripcion',
    },
    {
      key: 'acciones',
      label: 'Detalle',
      render: (row) => (
        <Button variant="ghost" size="sm" onClick={() => onShowDetail(row)}>
          Ver detalle
        </Button>
      ),
    },
  ]

  return <Table columns={columns} rows={registros} emptyMessage="No hay registros de bitacora." />
}
