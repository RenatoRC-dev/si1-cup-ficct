import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'
import { formatTurnoLabel } from '../../../../shared/utils/formatters'

function buildInitialState(bloque) {
  return {
    turno_id: bloque?.turno_id ? String(bloque.turno_id) : '',
    nombre: bloque?.nombre || '',
    hora_inicio: bloque?.hora_inicio || '',
    hora_fin: bloque?.hora_fin || '',
  }
}

export default function BloqueHorarioForm({ bloque, turnos, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(bloque))

  useEffect(() => {
    setForm(buildInitialState(bloque))
  }, [bloque])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      ...form,
      turno_id: Number(form.turno_id),
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Bloque horario</h3>
          <p className="page-description">
            Registre una franja horaria reutilizable. El dia especifico se define despues al crear la asignacion academica.
          </p>
        </div>

        <div className="grid-two">
          <Select
            label="Turno"
            name="turno_id"
            value={form.turno_id}
            onChange={handleChange}
            options={turnos.map((turno) => ({
              value: turno.id,
              label: formatTurnoLabel(turno.nombre),
            }))}
          />
          <Input label="Nombre" name="nombre" value={form.nombre} onChange={handleChange} />
          <Input
            label="Hora inicio"
            type="time"
            name="hora_inicio"
            value={form.hora_inicio}
            onChange={handleChange}
          />
          <Input
            label="Hora fin"
            type="time"
            name="hora_fin"
            value={form.hora_fin}
            onChange={handleChange}
          />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : bloque ? 'Actualizar bloque' : 'Registrar bloque'}
      </Button>
    </form>
  )
}
