import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(grupo) {
  return {
    gestion_id: grupo?.gestion?.id ? String(grupo.gestion.id) : '',
    codigo: grupo?.codigo || '',
    nombre: grupo?.nombre || '',
    capacidad_maxima: grupo?.capacidad_maxima || '',
  }
}

export default function GrupoForm({ grupo, gestiones, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(grupo))

  useEffect(() => {
    setForm(buildInitialState(grupo))
  }, [grupo])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      ...form,
      gestion_id: form.gestion_id ? Number(form.gestion_id) : undefined,
      capacidad_maxima: form.capacidad_maxima ? Number(form.capacidad_maxima) : null,
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos del grupo</h3>
          <p className="page-description">
            Si deja vacia la capacidad maxima, se usara el valor definido para la gestion seleccionada.
          </p>
        </div>
        <div className="grid-two">
          <Select
            label="Gestion"
            name="gestion_id"
            value={form.gestion_id}
            onChange={handleChange}
            options={(gestiones || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Input label="Codigo" name="codigo" value={form.codigo} onChange={handleChange} />
          <Input label="Nombre" name="nombre" value={form.nombre} onChange={handleChange} />
          <Input
            label="Capacidad maxima"
            type="number"
            min="1"
            max="70"
            name="capacidad_maxima"
            value={form.capacidad_maxima}
            onChange={handleChange}
          />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : grupo ? 'Actualizar grupo' : 'Registrar grupo'}
      </Button>
    </form>
  )
}
