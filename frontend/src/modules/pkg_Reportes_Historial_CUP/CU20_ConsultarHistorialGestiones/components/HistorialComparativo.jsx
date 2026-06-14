import Card from '../../../../shared/components/Card'
import Table from '../../../../shared/components/Table'

export default function HistorialComparativo({ comparacion }) {
  if (!comparacion) {
    return null
  }

  const rows = comparacion.tabla_comparativa || []
  const maxInscritos = Math.max(...rows.map((item) => Number(item.inscritos || 0)), 1)

  return (
    <div className="stack-lg">
      <Card className="card--padded stack-md">
        <div className="stack-xs">
          <p className="eyebrow">Comparativo</p>
          <h2>Resumen visual de gestiones</h2>
        </div>

        <div className="report-bars">
          {rows.map((item) => (
            <div key={item.id} className="report-bar-row">
              <div className="report-bar-meta">
                <span>{item.gestion}</span>
                <strong>{item.inscritos}</strong>
              </div>
              <div className="report-bar-track">
                <div className="report-bar-fill" style={{ width: `${Math.max((item.inscritos / maxInscritos) * 100, 6)}%` }} />
              </div>
            </div>
          ))}
        </div>
      </Card>

      <Card className="card--padded stack-md">
        <div className="stack-xs">
          <p className="eyebrow">Tabla</p>
          <h2>Comparacion de indicadores</h2>
        </div>

        <Table
          columns={[
            { key: 'gestion', label: 'Gestion' },
            { key: 'inscritos', label: 'Inscritos' },
            { key: 'habilitados', label: 'Habilitados' },
            { key: 'aprobados', label: 'Aprobados' },
            { key: 'reprobados', label: 'Reprobados' },
            { key: 'admitidos', label: 'Admitidos' },
            { key: 'aprobados_sin_cupo', label: 'Sin cupo' },
            { key: 'cupos_ofertados', label: 'Cupos' },
            { key: 'cupos_usados', label: 'Usados' },
            { key: 'promedio_general', label: 'Promedio' },
          ]}
          rows={rows.map((row, index) => ({ id: row.id || index + 1, ...row }))}
          emptyMessage="Seleccione al menos dos gestiones para comparar."
        />
      </Card>
    </div>
  )
}
