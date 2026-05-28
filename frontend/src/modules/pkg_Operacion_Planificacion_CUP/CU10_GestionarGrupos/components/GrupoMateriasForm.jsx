import { useEffect, useMemo, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'

export default function GrupoMateriasForm({ grupo, materiasGestion, onSubmit, loading }) {
  const [selectedIds, setSelectedIds] = useState([])

  const opciones = useMemo(
    () => (materiasGestion || []).filter((item) => item.gestion_id === grupo?.gestion_id),
    [grupo, materiasGestion],
  )

  useEffect(() => {
    setSelectedIds((grupo?.materias || []).map((item) => item.gestion_materia_id))
  }, [grupo])

  function toggleId(id) {
    setSelectedIds((current) => (
      current.includes(id) ? current.filter((item) => item !== id) : [...current, id]
    ))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({ gestion_materia_ids: selectedIds })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Materias del grupo</h3>
          <p className="page-description">Solo se pueden usar materias activas de la misma gestion.</p>
        </div>

        {opciones.map((item) => (
          <label key={item.id} className="actions">
            <input
              type="checkbox"
              checked={selectedIds.includes(item.id)}
              onChange={() => toggleId(item.id)}
            />
            <span>{item.materia?.codigo} - {item.materia?.nombre}</span>
          </label>
        ))}

        {!opciones.length && <p className="feedback">No hay materias activas configuradas para esta gestion.</p>}
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : 'Guardar materias'}
      </Button>
    </form>
  )
}
