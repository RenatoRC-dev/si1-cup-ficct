import Card from '../../../../shared/components/Card'

function formatValue(value) {
  if (Array.isArray(value)) {
    return value.length
  }

  if (typeof value === 'number') {
    return Number.isInteger(value) ? value : value.toFixed(2)
  }

  if (value && typeof value === 'object') {
    return Object.keys(value).length
  }

  return value ?? '-'
}

export default function KpiCards({ kpis = {} }) {
  const entries = Object.entries(kpis)

  if (!entries.length) {
    return null
  }

  return (
    <div className="report-kpi-grid">
      {entries.map(([key, value]) => (
        <Card key={key} className="card--padded summary-card stack-sm">
          <span className="summary-card__label">{key.replaceAll('_', ' ')}</span>
          <strong>{formatValue(value)}</strong>
        </Card>
      ))}
    </div>
  )
}
