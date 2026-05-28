import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'

function buildInitialState(carrera) {
  return {
    codigo: carrera?.codigo || '',
    nombre: carrera?.nombre || '',
  }
}

export default function CarreraForm({ carrera, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(carrera))

  useEffect(() => {
    setForm(buildInitialState(carrera))
  }, [carrera])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit(form)
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos de la carrera</h3>
          <p className="page-description">
            Registre carreras vigentes para usarlas luego en la definición de cupos.
          </p>
        </div>

        <div className="grid-two">
          <Input label="Código" name="codigo" value={form.codigo} onChange={handleChange} />
          <Input label="Nombre" name="nombre" value={form.nombre} onChange={handleChange} />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : carrera ? 'Actualizar carrera' : 'Crear carrera'}
      </Button>
    </form>
  )
}
