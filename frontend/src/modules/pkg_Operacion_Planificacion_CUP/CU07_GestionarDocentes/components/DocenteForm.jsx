import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(docente) {
  return {
    ci: docente?.persona?.ci || '',
    nombres: docente?.persona?.nombres || '',
    apellido_paterno: docente?.persona?.apellido_paterno || '',
    apellido_materno: docente?.persona?.apellido_materno || '',
    sexo: docente?.persona?.sexo || 'M',
    telefono: docente?.persona?.telefono || '',
    correo: docente?.persona?.correo || '',
    codigo_docente: docente?.codigo_docente || '',
  }
}

export default function DocenteForm({ docente, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(docente))

  useEffect(() => {
    setForm(buildInitialState(docente))
  }, [docente])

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
          <h3>Datos del docente</h3>
          <p className="page-description">
            Registre la persona base y el codigo institucional del docente CUP.
          </p>
        </div>

        <div className="grid-two">
          <Input label="CI" name="ci" value={form.ci} onChange={handleChange} />
          <Input label="Codigo docente" name="codigo_docente" value={form.codigo_docente} onChange={handleChange} />
          <Input label="Nombres" name="nombres" value={form.nombres} onChange={handleChange} />
          <Input
            label="Apellido paterno"
            name="apellido_paterno"
            value={form.apellido_paterno}
            onChange={handleChange}
          />
          <Input
            label="Apellido materno"
            name="apellido_materno"
            value={form.apellido_materno}
            onChange={handleChange}
          />
          <Select
            label="Sexo"
            name="sexo"
            value={form.sexo}
            onChange={handleChange}
            placeholder="Seleccione sexo"
            options={[
              { value: 'M', label: 'Masculino' },
              { value: 'F', label: 'Femenino' },
            ]}
          />
          <Input label="Telefono" name="telefono" value={form.telefono} onChange={handleChange} />
          <Input label="Correo" name="correo" value={form.correo} onChange={handleChange} />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : docente ? 'Actualizar docente' : 'Registrar docente'}
      </Button>
    </form>
  )
}
