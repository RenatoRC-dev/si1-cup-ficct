import { useEffect, useMemo, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import EmptyState from '../../../../shared/components/EmptyState'

export default function PostulantesGrupoPanel({ grupo, postulantes, onSubmit, loading }) {
  const [selectedIds, setSelectedIds] = useState([])

  const postulantesGestion = useMemo(
    () => (postulantes || []).filter((item) => item.gestion_id === grupo?.gestion_id),
    [grupo, postulantes],
  )

  useEffect(() => {
    setSelectedIds((grupo?.postulantes || []).map((item) => item.postulante.id))
  }, [grupo])

  function toggleId(id) {
    setSelectedIds((current) => (
      current.includes(id) ? current.filter((item) => item !== id) : [...current, id]
    ))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({ postulante_ids: selectedIds })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Asignar postulantes</h3>
          <p className="page-description">
            Solo aparecen postulantes habilitados de la misma gestion para mantener la organizacion academica.
          </p>
        </div>

        {postulantesGestion.length ? (
          <div className="checkbox-list">
            {postulantesGestion.map((item) => (
              <label key={item.id} className="checkbox-option">
                <input
                  type="checkbox"
                  checked={selectedIds.includes(item.id)}
                  onChange={() => toggleId(item.id)}
                />
                <div className="stack-xs">
                  <strong>{item.codigo_registro || 'Sin codigo'} - {item.nombre_completo}</strong>
                  <span className="page-description">
                    {item.ya_asignado
                      ? `Actualmente pertenece a ${item.grupo_actual || 'otro grupo activo'}.`
                      : 'Disponible para este grupo.'}
                  </span>
                </div>
              </label>
            ))}
          </div>
        ) : (
          <EmptyState
            title="No existen postulantes habilitados disponibles."
            description="Primero registre gestiones, materias y postulantes habilitados."
          />
        )}
      </Card>

      <Button type="submit" disabled={loading || !postulantesGestion.length}>
        {loading ? 'Guardando...' : 'Guardar postulantes'}
      </Button>
    </form>
  )
}
