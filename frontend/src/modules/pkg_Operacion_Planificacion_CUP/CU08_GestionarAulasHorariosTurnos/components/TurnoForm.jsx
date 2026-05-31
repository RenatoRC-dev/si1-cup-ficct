import { useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Select from '../../../../shared/components/Select'
import { formatTurnoLabel } from '../../../../shared/utils/formatters'

const TURNOS = [
  { value: 'MANANA', label: formatTurnoLabel('MANANA') },
  { value: 'TARDE', label: formatTurnoLabel('TARDE') },
  { value: 'NOCHE', label: formatTurnoLabel('NOCHE') },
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
          <p className="page-description">
            Defina los turnos institucionales para organizar bloques reutilizables durante la gestion.
          </p>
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
