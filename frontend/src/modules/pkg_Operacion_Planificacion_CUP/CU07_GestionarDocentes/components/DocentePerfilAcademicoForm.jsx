import { useEffect, useState } from 'react'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'

function buildInitialState(docente) {
  return {
    especialidad_ids: (docente?.especialidades || []).map((item) => item.especialidad_cargo_id),
    materia_ids: (docente?.materias_compatibles || []).map((item) => item.materia_id),
  }
}

function toggleValue(currentValues, targetValue) {
  return currentValues.includes(targetValue)
    ? currentValues.filter((value) => value !== targetValue)
    : [...currentValues, targetValue]
}

export default function DocentePerfilAcademicoForm({
  docente,
  especialidades,
  materias,
  onSubmit,
  loading,
}) {
  const [form, setForm] = useState(() => buildInitialState(docente))

  useEffect(() => {
    setForm(buildInitialState(docente))
  }, [docente])

  function handleToggle(field, value) {
    setForm((current) => ({
      ...current,
      [field]: toggleValue(current[field], value),
    }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit(form)
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Resumen del docente</h3>
          <p className="page-description">
            {docente?.nombre_completo} - {docente?.codigo_docente}
          </p>
          <div className="badge-list">
            <Badge tone={docente?.estado === 'ACTIVO' ? 'success' : 'neutral'}>{docente?.estado}</Badge>
            <Badge tone="info">{docente?.persona?.ci || 'Sin CI'}</Badge>
          </div>
        </div>
      </Card>

      <div className="grid-two">
        <Card className="card--soft card--padded stack-lg">
          <div className="stack-sm">
            <h3>Especialidades</h3>
            <p className="page-description">Solo se muestran especialidades activas habilitadas para docentes.</p>
          </div>

          <div className="stack-sm">
            {especialidades.map((item) => (
              <label key={item.id} className="checkbox-field">
                <input
                  type="checkbox"
                  checked={form.especialidad_ids.includes(item.id)}
                  onChange={() => handleToggle('especialidad_ids', item.id)}
                />
                <span>{item.nombre}</span>
              </label>
            ))}
            {especialidades.length === 0 && <p className="feedback">No hay especialidades activas disponibles.</p>}
          </div>
        </Card>

        <Card className="card--soft card--padded stack-lg">
          <div className="stack-sm">
            <h3>Materias compatibles</h3>
            <p className="page-description">Seleccione las materias que el docente puede dictar en el CUP.</p>
          </div>

          <div className="stack-sm">
            {materias.map((item) => (
              <label key={item.id} className="checkbox-field">
                <input
                  type="checkbox"
                  checked={form.materia_ids.includes(item.id)}
                  onChange={() => handleToggle('materia_ids', item.id)}
                />
                <span>{item.codigo} - {item.nombre}</span>
              </label>
            ))}
            {materias.length === 0 && <p className="feedback">No hay materias activas disponibles.</p>}
          </div>
        </Card>
      </div>

      <Card className="card--soft card--padded stack-md">
        <div className="stack-sm">
          <h3>Contrataciones registradas</h3>
          <p className="page-description">Se muestran como referencia antes de actualizar el perfil academico.</p>
        </div>
        {(docente?.contrataciones || []).length === 0 ? (
          <p className="feedback">El docente aun no tiene contrataciones registradas.</p>
        ) : (
          (docente?.contrataciones || []).map((item) => (
            <div key={item.id} className="actions">
              <Badge tone="info">{item.gestion?.codigo}</Badge>
              <span>{item.gestion?.nombre}</span>
              <span>Max. grupos: {item.max_grupos_asignables}</span>
            </div>
          ))
        )}
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : 'Guardar perfil academico'}
      </Button>
    </form>
  )
}
