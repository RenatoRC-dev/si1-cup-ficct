import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Table from '../../../../shared/components/Table'

function getEstadoTone(estado) {
  if (estado === 'ACTIVA') return 'success'
  if (estado === 'CERRADA') return 'danger'
  if (estado === 'EVALUACION' || estado === 'ADMISION') return 'amber'
  if (estado === 'PUBLICADA') return 'info'
  return 'neutral'
}

export default function GestionesTable({
  gestiones,
  onShow,
  onEdit,
  onActivar,
  onCerrar,
}) {
  const columns = [
    { key: 'codigo', label: 'Código' },
    { key: 'nombre', label: 'Nombre' },
    {
      key: 'periodo',
      label: 'Periodo',
      render: (row) => `${row.fecha_inicio} a ${row.fecha_fin}`,
    },
    {
      key: 'capacidad_maxima_grupo',
      label: 'Capacidad',
    },
    {
      key: 'nota_minima_aprobacion',
      label: 'Nota mínima',
      render: (row) => Number(row.nota_minima_aprobacion).toFixed(2),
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
          <Button variant="ghost" size="sm" onClick={() => onShow(row)}>
            Ver
          </Button>
          {row.estado !== 'CERRADA' && (
            <Button variant="ghost" size="sm" onClick={() => onEdit(row)}>
              Editar
            </Button>
          )}
          {row.estado !== 'ACTIVA' && row.estado !== 'CERRADA' && (
            <Button variant="secondary" size="sm" onClick={() => onActivar(row)}>
              Activar
            </Button>
          )}
          {row.estado !== 'CERRADA' && (
            <Button variant="danger" size="sm" onClick={() => onCerrar(row)}>
              Cerrar
            </Button>
          )}
        </div>
      ),
    },
  ]

  return <Table columns={columns} rows={gestiones} emptyMessage="No hay gestiones registradas." />
}
