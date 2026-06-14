import Card from '../../../../shared/components/Card'
import Table from '../../../../shared/components/Table'

export default function ReporteTable({ title, reporte }) {
  if (!reporte) {
    return null
  }

  return (
    <Card className="card--padded stack-md">
      <div className="stack-xs">
        <p className="eyebrow">Detalle</p>
        <h2>{title || reporte.titulo || 'Tabla de reporte'}</h2>
      </div>

      <Table
        columns={(reporte.columnas || []).map((item) => ({
          key: item.key,
          label: item.label,
        }))}
        rows={(reporte.filas || []).map((row, index) => ({
          id: row.id || `${index}-${row.codigo_registro || row.carrera || row.etapa || 'fila'}`,
          ...row,
        }))}
        emptyMessage="No hay datos para mostrar."
      />
    </Card>
  )
}
