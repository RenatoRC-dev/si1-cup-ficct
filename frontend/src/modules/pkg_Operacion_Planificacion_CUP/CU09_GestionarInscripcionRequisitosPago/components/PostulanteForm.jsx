import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(postulante) {
  return {
    gestion_id: postulante?.gestion?.id ? String(postulante.gestion.id) : '',
    ciudad_id: postulante?.ciudad?.id ? String(postulante.ciudad.id) : '',
    ci: postulante?.persona?.ci || '',
    nombres: postulante?.persona?.nombres || '',
    apellido_paterno: postulante?.persona?.apellido_paterno || '',
    apellido_materno: postulante?.persona?.apellido_materno || '',
    sexo: postulante?.persona?.sexo || 'M',
    telefono: postulante?.persona?.telefono || '',
    correo: postulante?.persona?.correo || '',
    colegio_procedencia: postulante?.colegio_procedencia || '',
    carrera_primera_id: postulante?.carrera_primera?.id ? String(postulante.carrera_primera.id) : '',
    carrera_segunda_id: postulante?.carrera_segunda?.id ? String(postulante.carrera_segunda.id) : '',
    observacion: postulante?.observacion || '',
  }
}

export default function PostulanteForm({ postulante, catalogos, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(postulante))

  useEffect(() => {
    setForm(buildInitialState(postulante))
  }, [postulante])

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
          <h3>Datos del postulante</h3>
          <p className="page-description">
            El registro base deja al postulante pendiente hasta completar requisitos y pago.
          </p>
        </div>

        <div className="grid-two">
          <Select
            label="Gestion"
            name="gestion_id"
            value={form.gestion_id}
            onChange={handleChange}
            options={(catalogos.gestiones || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Ciudad"
            name="ciudad_id"
            value={form.ciudad_id}
            onChange={handleChange}
            options={(catalogos.ciudades || []).map((item) => ({
              value: item.id,
              label: `${item.nombre} - ${item.clasificacion_localidad?.nombre || 'LOCALIDAD'}`,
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
            label="Primera opcion"
            name="carrera_primera_id"
            value={form.carrera_primera_id}
            onChange={handleChange}
            options={(catalogos.carreras || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Segunda opcion"
            name="carrera_segunda_id"
            value={form.carrera_segunda_id}
            onChange={handleChange}
            options={(catalogos.carreras || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
        </div>

        <Input
          as="textarea"
          label="Observacion"
          name="observacion"
          rows="3"
          value={form.observacion}
          onChange={handleChange}
        />
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : postulante ? 'Actualizar postulante' : 'Registrar postulante'}
      </Button>
    </form>
  )
}
