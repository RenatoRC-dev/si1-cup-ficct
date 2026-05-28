import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'

function buildInitialState(aula) {
  return {
    codigo: aula?.codigo || '',
    capacidad: aula?.capacidad || '',
    piso: aula?.piso || '',
  }
}

export default function AulaForm({ aula, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(aula))

  useEffect(() => {
    setForm(buildInitialState(aula))
  }, [aula])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      ...form,
      capacidad: Number(form.capacidad),
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos del aula</h3>
          <p className="page-description">Registre la infraestructura fisica que luego sera usada en asignaciones.</p>
        </div>

        <div className="grid-two">
          <Input label="Codigo" name="codigo" value={form.codigo} onChange={handleChange} />
          <Input
            label="Capacidad"
            type="number"
            min="1"
            name="capacidad"
            value={form.capacidad}
            onChange={handleChange}
          />
          <Input label="Piso" name="piso" value={form.piso} onChange={handleChange} />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : aula ? 'Actualizar aula' : 'Registrar aula'}
      </Button>
    </form>
  )
}
