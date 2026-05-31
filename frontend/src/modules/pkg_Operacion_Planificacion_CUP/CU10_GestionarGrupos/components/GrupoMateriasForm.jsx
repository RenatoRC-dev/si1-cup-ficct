import { useEffect, useMemo, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'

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
          <p className="page-description">
            Seleccione las materias activas de la misma gestion para organizar el trabajo academico del grupo.
          </p>
        </div>

        {opciones.length ? (
          <div className="checkbox-list">
            {opciones.map((item) => (
              <label key={item.id} className="checkbox-option">
                <input
                  type="checkbox"
                  checked={selectedIds.includes(item.id)}
                  onChange={() => toggleId(item.id)}
                />
                <div className="stack-xs">
                  <strong>{item.materia?.codigo} - {item.materia?.nombre}</strong>
                  <span className="page-description">
                    {item.gestion?.codigo ? `Gestion ${item.gestion.codigo}` : 'Materia disponible para el grupo'}
                  </span>
                </div>
              </label>
            ))}
          </div>
        ) : (
          <EmptyState
            title="No existen materias disponibles para este grupo."
            description="Primero registre gestiones y materias activas para continuar."
          />
        )}
      </Card>

      <Button type="submit" disabled={loading || !opciones.length}>
        {loading ? 'Guardando...' : 'Guardar materias'}
      </Button>
    </form>
  )
}
