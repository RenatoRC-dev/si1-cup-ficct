import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'

function buildInitialState(materia) {
  return {
    codigo: materia?.codigo || '',
    nombre: materia?.nombre || '',
  }
}

export default function MateriaForm({ materia, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(materia))

  useEffect(() => {
    setForm(buildInitialState(materia))
  }, [materia])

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
          <h3>Datos de la materia</h3>
          <p className="page-description">
            Registre materias base del CUP para luego asignarlas a gestiones y grupos.
          </p>
        </div>

        <div className="grid-two">
          <Input label="Código" name="codigo" value={form.codigo} onChange={handleChange} />
          <Input label="Nombre" name="nombre" value={form.nombre} onChange={handleChange} />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : materia ? 'Actualizar materia' : 'Crear materia'}
      </Button>
    </form>
  )
}
