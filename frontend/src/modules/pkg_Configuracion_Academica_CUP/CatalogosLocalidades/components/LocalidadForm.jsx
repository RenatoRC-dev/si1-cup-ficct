import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(localidad) {
  return {
    nombre: localidad?.nombre || '',
    clasificacion_localidad_id: localidad?.clasificacion_localidad?.id
      ? String(localidad.clasificacion_localidad.id)
      : '',
  }
}

export default function LocalidadForm({ localidad, clasificaciones, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(localidad))

  useEffect(() => {
    setForm(buildInitialState(localidad))
  }, [localidad])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      nombre: form.nombre,
      clasificacion_localidad_id: Number(form.clasificacion_localidad_id),
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos de la localidad</h3>
          <p className="page-description">
            Registre localidades y su clasificacion para ordenar la procedencia de los postulantes.
          </p>
        </div>

        <div className="grid-two">
          <Input
            label="Localidad"
            name="nombre"
            value={form.nombre}
            onChange={handleChange}
          />
          <Select
            label="Clasificacion"
            name="clasificacion_localidad_id"
            value={form.clasificacion_localidad_id}
            onChange={handleChange}
            options={(clasificaciones || [])
              .filter((item) => item.estado === 'ACTIVO')
              .map((item) => ({
                value: item.id,
                label: item.nombre,
              }))}
          />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : localidad ? 'Actualizar localidad' : 'Registrar localidad'}
      </Button>
    </form>
  )
}
