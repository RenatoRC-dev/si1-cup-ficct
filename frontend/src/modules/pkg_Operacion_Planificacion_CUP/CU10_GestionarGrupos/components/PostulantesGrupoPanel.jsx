import { useEffect, useMemo, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'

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
          <p className="page-description">Solo aparecen postulantes habilitados de la misma gestion.</p>
        </div>

        {postulantesGestion.map((item) => (
          <label key={item.id} className="actions">
            <input
              type="checkbox"
              checked={selectedIds.includes(item.id)}
              onChange={() => toggleId(item.id)}
            />
            <span>{item.codigo_registro || 'Sin codigo'} - {item.nombre_completo}</span>
            {item.ya_asignado && <span className="page-description">({item.grupo_actual || 'ya asignado'})</span>}
          </label>
        ))}

        {!postulantesGestion.length && <p className="feedback">No hay postulantes habilitados disponibles para esta gestion.</p>}
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : 'Guardar postulantes'}
      </Button>
    </form>
  )
}
