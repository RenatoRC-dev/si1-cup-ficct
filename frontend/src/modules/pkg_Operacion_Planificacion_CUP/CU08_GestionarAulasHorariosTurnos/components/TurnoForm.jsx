import { useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Select from '../../../../shared/components/Select'

const TURNOS = [
  { value: 'MANANA', label: 'MANANA' },
  { value: 'TARDE', label: 'TARDE' },
  { value: 'NOCHE', label: 'NOCHE' },
]

export default function TurnoForm({ onSubmit, loading }) {
  const [form, setForm] = useState({
    nombre: '',
    estado: 'ACTIVO',
  })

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
          <h3>Registrar turno</h3>
          <p className="page-description">Use solo los valores permitidos por la base: MANANA, TARDE y NOCHE.</p>
        </div>

        <Select
          label="Nombre"
          name="nombre"
          value={form.nombre}
          onChange={handleChange}
          options={TURNOS}
        />

        <Select
          label="Estado"
          name="estado"
          value={form.estado}
          onChange={handleChange}
          options={[
            { value: 'ACTIVO', label: 'ACTIVO' },
            { value: 'INACTIVO', label: 'INACTIVO' },
          ]}
        />
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : 'Registrar turno'}
      </Button>
    </form>
  )
}
