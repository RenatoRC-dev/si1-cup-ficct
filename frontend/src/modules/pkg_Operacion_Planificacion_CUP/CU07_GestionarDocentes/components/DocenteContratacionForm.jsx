import { useEffect, useState } from 'react'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(docente) {
  return {
    gestion_id: '',
    max_grupos_asignables: '4',
    fecha_contratacion: '',
    observacion: '',
    docente_codigo: docente?.codigo_docente || '',
  }
}

export default function DocenteContratacionForm({
  docente,
  gestiones,
  onSubmit,
  loading,
}) {
  const [form, setForm] = useState(() => buildInitialState(docente))

  useEffect(() => {
    setForm(buildInitialState(docente))
  }, [docente])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      ...form,
      gestion_id: Number(form.gestion_id),
      max_grupos_asignables: Number(form.max_grupos_asignables),
    })
  }

  const gestionesDisponibles = gestiones.filter((gestion) => {
    return !(docente?.contrataciones || []).some((item) => item.gestion_id === gestion.id)
  })
  const tieneMateriasCompatibles = (docente?.materias_compatibles || []).length > 0
  const puedeContratar = docente?.estado === 'ACTIVO' && tieneMateriasCompatibles && gestionesDisponibles.length > 0

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Docente seleccionado</h3>
          <p className="page-description">
            {docente?.nombre_completo} - {docente?.persona?.correo || 'Sin correo'}
          </p>
          <div className="badge-list">
            <Badge tone={docente?.estado === 'ACTIVO' ? 'success' : 'neutral'}>{docente?.estado}</Badge>
            <Badge tone="info">{docente?.codigo_docente}</Badge>
          </div>
        </div>
      </Card>

      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Nueva contratacion</h3>
          <p className="page-description">
            La gestion no debe estar cerrada y el maximo de grupos debe quedar entre 1 y 4.
          </p>
          {!tieneMateriasCompatibles && (
            <div className="notice notice--warning">
              Este docente no tiene materias compatibles activas. Primero actualice su perfil academico.
            </div>
          )}
        </div>

        <div className="grid-two">
          <Select
            label="Gestion CUP"
            name="gestion_id"
            value={form.gestion_id}
            onChange={handleChange}
            options={gestionesDisponibles.map((gestion) => ({
              value: gestion.id,
              label: `${gestion.codigo} - ${gestion.nombre}`,
            }))}
          />
          <Input
            label="Max. grupos asignables"
            type="number"
            min="1"
            max="4"
            name="max_grupos_asignables"
            value={form.max_grupos_asignables}
            onChange={handleChange}
          />
          <Input
            label="Fecha de contratacion"
            type="date"
            name="fecha_contratacion"
            value={form.fecha_contratacion}
            onChange={handleChange}
          />
        </div>

        <Input
          label="Observacion"
          as="textarea"
          rows="4"
          name="observacion"
          value={form.observacion}
          onChange={handleChange}
        />
      </Card>

      <Card className="card--soft card--padded stack-md">
        <div className="stack-sm">
          <h3>Contrataciones previas</h3>
          <p className="page-description">No se puede repetir la misma gestion para un docente.</p>
        </div>

        {(docente?.contrataciones || []).length === 0 ? (
          <p className="feedback">No hay contrataciones previas registradas.</p>
        ) : (
          (docente?.contrataciones || []).map((item) => (
            <div key={item.id} className="actions">
              <Badge tone="info">{item.gestion?.codigo}</Badge>
              <span>{item.gestion?.nombre}</span>
              <span>{item.estado_contratacion}</span>
              <span>Max. grupos: {item.max_grupos_asignables}</span>
            </div>
          ))
        )}
      </Card>

      <Button type="submit" disabled={loading || !puedeContratar}>
        {loading ? 'Guardando...' : 'Registrar contratacion'}
      </Button>
    </form>
  )
}
