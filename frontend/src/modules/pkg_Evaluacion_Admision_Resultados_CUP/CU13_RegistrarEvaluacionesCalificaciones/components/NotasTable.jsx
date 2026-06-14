import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'

export default function NotasTable({
  rows = [],
  notas = {},
  onChange,
  onSubmit,
  loading,
}) {
  if (!rows.length) {
    return (
      <EmptyState
        title="No hay postulantes para registrar notas."
        description="Seleccione grupo, materia y evaluacion para cargar la lista."
      />
    )
  }

  return (
    <form
      className="stack-lg"
      onSubmit={(event) => {
        event.preventDefault()
        onSubmit()
      }}
    >
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Registro de notas</h3>
          <p className="page-description">
            Solo se aceptan notas entre 0 y 100 para postulantes habilitados.
          </p>
        </div>

        <div className="table-wrapper">
          <table className="table">
            <thead>
              <tr>
                <th>Codigo</th>
                <th>Postulante</th>
                <th>Estado</th>
                <th>Nota</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.postulante_id}>
                  <td>{row.codigo_registro || 'Sin codigo'}</td>
                  <td>{row.nombre_completo}</td>
                  <td>{row.estado}</td>
                  <td>
                    <input
                      className="field__control"
                      type="number"
                      min="0"
                      max="100"
                      step="0.01"
                      value={notas[row.postulante_id] ?? ''}
                      onChange={(event) => onChange(row.postulante_id, event.target.value)}
                    />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando notas...' : 'Guardar notas'}
      </Button>
    </form>
  )
}
