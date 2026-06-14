import Card from '../../../../shared/components/Card'

function getItems(section) {
  if (!section) {
    return []
  }

  if (Array.isArray(section)) {
    return section
  }

  if (Array.isArray(section.filas)) {
    return section.filas
  }

  if (Array.isArray(section.aulas_libres)) {
    return section.aulas_libres
  }

  if (Array.isArray(section.aulas_ocupadas)) {
    return section.aulas_ocupadas
  }

  return []
}

function getLabel(item) {
  return item.etapa || item.carrera || item.materia || item.estado || item.docente || item.procedencia || item.nombre || item.grupo || 'Dato'
}

function getValue(item) {
  return item.total
    ?? item.demanda_total
    ?? item.ocupacion_cupos
    ?? item.promedio_materia
    ?? item.faltantes
    ?? item.aulas_libres
    ?? item.grupos_asignados
    ?? item.asignados
    ?? 0
}

export default function ReporteCharts({ secciones = {} }) {
  const visibles = Object.entries(secciones).slice(0, 6)

  if (!visibles.length) {
    return null
  }

  return (
    <div className="grid-two">
      {visibles.map(([key, section]) => {
        const items = getItems(section).slice(0, 6)
        const max = Math.max(...items.map((item) => Number(getValue(item) || 0)), 1)

        return (
          <Card key={key} className="card--padded stack-md">
            <div className="stack-xs">
              <p className="eyebrow">Visual</p>
              <h3>{key.replaceAll('_', ' ')}</h3>
            </div>

            {items.length ? (
              <div className="report-bars">
                {items.map((item, index) => {
                  const value = Number(getValue(item) || 0)
                  const width = `${Math.max((value / max) * 100, 6)}%`

                  return (
                    <div key={`${key}-${index}`} className="report-bar-row">
                      <div className="report-bar-meta">
                        <span>{getLabel(item)}</span>
                        <strong>{value}</strong>
                      </div>
                      <div className="report-bar-track">
                        <div className="report-bar-fill" style={{ width }} />
                      </div>
                    </div>
                  )
                })}
              </div>
            ) : (
              <p className="feedback">No hay datos visuales para esta seccion.</p>
            )}
          </Card>
        )
      })}
    </div>
  )
}
