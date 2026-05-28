import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'

function buildInitialState(gestion) {
  return {
    codigo: gestion?.codigo || '',
    nombre: gestion?.nombre || '',
    fecha_inicio: gestion?.fecha_inicio || '',
    fecha_fin: gestion?.fecha_fin || '',
    capacidad_maxima_grupo: gestion?.capacidad_maxima_grupo || 70,
    nota_minima_aprobacion: gestion?.nota_minima_aprobacion || 60,
    observacion: gestion?.observacion || '',
  }
}

export default function GestionForm({ gestion, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(gestion))

  useEffect(() => {
    setForm(buildInitialState(gestion))
  }, [gestion])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      ...form,
      capacidad_maxima_grupo: Number(form.capacidad_maxima_grupo),
      nota_minima_aprobacion: Number(form.nota_minima_aprobacion),
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos de la gestión</h3>
          <p className="page-description">
            Registre el periodo CUP respetando fechas, capacidad de grupo y nota mínima.
          </p>
        </div>

        <div className="grid-two">
          <Input label="Código" name="codigo" value={form.codigo} onChange={handleChange} />
          <Input label="Nombre" name="nombre" value={form.nombre} onChange={handleChange} />
          <Input
            label="Fecha de inicio"
            type="date"
            name="fecha_inicio"
            value={form.fecha_inicio}
            onChange={handleChange}
          />
          <Input
            label="Fecha de fin"
            type="date"
            name="fecha_fin"
            value={form.fecha_fin}
            onChange={handleChange}
          />
          <Input
            label="Capacidad máxima por grupo"
            type="number"
            min="1"
            max="70"
            name="capacidad_maxima_grupo"
            value={form.capacidad_maxima_grupo}
            onChange={handleChange}
          />
          <Input
            label="Nota mínima de aprobación"
            type="number"
            min="0"
            max="100"
            step="0.01"
            name="nota_minima_aprobacion"
            value={form.nota_minima_aprobacion}
            onChange={handleChange}
          />
        </div>

        <Input
          label="Observación"
          name="observacion"
          as="textarea"
          rows="4"
          value={form.observacion}
          onChange={handleChange}
          placeholder="Opcional"
        />
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : gestion ? 'Actualizar gestión' : 'Crear gestión'}
      </Button>
    </form>
  )
}
