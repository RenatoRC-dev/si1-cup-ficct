import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState() {
  return {
    gestion_id: '',
    ciudad_id: '',
    ci: '',
    nombres: '',
    apellido_paterno: '',
    apellido_materno: '',
    sexo: 'M',
    telefono: '',
    correo: '',
    colegio_procedencia: '',
    carrera_primera_id: '',
    carrera_segunda_id: '',
  }
}

export default function PreRegistroPostulanteForm({ catalogos, onSubmit, loading }) {
  const [form, setForm] = useState(buildInitialState)

  useEffect(() => {
    setForm(buildInitialState())
  }, [catalogos.gestiones?.length])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      ...form,
      gestion_id: Number(form.gestion_id),
      ciudad_id: Number(form.ciudad_id),
      carrera_primera_id: Number(form.carrera_primera_id),
      carrera_segunda_id: form.carrera_segunda_id ? Number(form.carrera_segunda_id) : null,
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h2>Formulario de preinscripcion</h2>
          <p className="page-description">
            Este registro deja sus datos en estado pendiente. El codigo oficial se asigna despues de la revision documental y del pago.
          </p>
        </div>

        <div className="grid-two">
          <Select
            label="Gestion CUP"
            name="gestion_id"
            value={form.gestion_id}
            onChange={handleChange}
            options={(catalogos.gestiones || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Ciudad o localidad"
            name="ciudad_id"
            value={form.ciudad_id}
            onChange={handleChange}
            options={(catalogos.ciudades || []).map((item) => ({
              value: item.id,
              label: `${item.nombre} - ${item.clasificacion_localidad?.nombre || 'Localidad'}`,
            }))}
          />
          <Input label="CI" name="ci" value={form.ci} onChange={handleChange} />
          <Input label="Nombres" name="nombres" value={form.nombres} onChange={handleChange} />
          <Input label="Apellido paterno" name="apellido_paterno" value={form.apellido_paterno} onChange={handleChange} />
          <Input label="Apellido materno" name="apellido_materno" value={form.apellido_materno} onChange={handleChange} />
          <Select
            label="Sexo"
            name="sexo"
            value={form.sexo}
            onChange={handleChange}
            options={[
              { value: 'M', label: 'Masculino' },
              { value: 'F', label: 'Femenino' },
            ]}
          />
          <Input label="Telefono" name="telefono" value={form.telefono} onChange={handleChange} />
          <Input label="Correo" name="correo" value={form.correo} onChange={handleChange} />
          <Input
            label="Colegio de procedencia"
            name="colegio_procedencia"
            value={form.colegio_procedencia}
            onChange={handleChange}
          />
          <Select
            label="Primera opcion de carrera"
            name="carrera_primera_id"
            value={form.carrera_primera_id}
            onChange={handleChange}
            options={(catalogos.carreras || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Segunda opcion de carrera"
            name="carrera_segunda_id"
            value={form.carrera_segunda_id}
            onChange={handleChange}
            options={(catalogos.carreras || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Registrando...' : 'Registrar preinscripcion'}
      </Button>
    </form>
  )
}
