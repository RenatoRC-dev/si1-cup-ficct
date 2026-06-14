import { useEffect, useMemo, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(evaluacion, prefill) {
  return {
    gestion_id: evaluacion?.gestion_id || prefill?.gestion_id || '',
    gestion_materia_id: evaluacion?.gestion_materia_id || prefill?.gestion_materia_id || '',
    numero_evaluacion: evaluacion?.numero_evaluacion || 1,
    nombre: evaluacion?.nombre || '',
    ponderacion: evaluacion?.ponderacion || '',
    estado: evaluacion?.estado || 'ACTIVO',
  }
}

export default function EvaluacionForm({
  evaluacion,
  grupos = [],
  gestiones = [],
  prefill,
  onSubmit,
  onCancel,
  loading,
}) {
  const [form, setForm] = useState(() => buildInitialState(evaluacion, prefill))

  useEffect(() => {
    setForm(buildInitialState(evaluacion, prefill))
  }, [evaluacion, prefill])

  const materiasOptions = useMemo(() => {
    const materiasMap = new Map()

    grupos
      .filter((grupo) => String(grupo.gestion_id) === String(form.gestion_id))
      .forEach((grupo) => {
        ;(grupo.grupo_materias || []).forEach((materia) => {
          if (!materiasMap.has(materia.gestion_materia_id)) {
            materiasMap.set(materia.gestion_materia_id, {
              value: materia.gestion_materia_id,
              label: `${materia.codigo} - ${materia.nombre}`,
            })
          }
        })
      })

    return Array.from(materiasMap.values())
  }, [form.gestion_id, grupos])

  function handleChange(event) {
    const { name, value } = event.target

    setForm((current) => {
      if (name === 'gestion_id') {
        return {
          ...current,
          gestion_id: value,
          gestion_materia_id: '',
        }
      }

      return {
        ...current,
        [name]: value,
      }
    })
  }

  function handleSubmit(event) {
    event.preventDefault()

    onSubmit({
      ...form,
      gestion_id: Number(form.gestion_id),
      gestion_materia_id: Number(form.gestion_materia_id),
      numero_evaluacion: Number(form.numero_evaluacion),
      ponderacion: Number(form.ponderacion),
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>{evaluacion ? 'Editar evaluacion' : 'Registrar evaluacion'}</h3>
          <p className="page-description">
            Configure la evaluacion de la materia con su numero y ponderacion.
          </p>
        </div>

        <div className="grid-two">
          <Select
            label="Gestion"
            name="gestion_id"
            value={form.gestion_id}
            onChange={handleChange}
            options={gestiones.map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Materia"
            name="gestion_materia_id"
            value={form.gestion_materia_id}
            onChange={handleChange}
            options={materiasOptions}
            placeholder={form.gestion_id ? 'Seleccione una materia' : 'Primero seleccione una gestion'}
          />
          <Select
            label="Numero de evaluacion"
            name="numero_evaluacion"
            value={form.numero_evaluacion}
            onChange={handleChange}
            options={[
              { value: 1, label: 'Evaluacion 1' },
              { value: 2, label: 'Evaluacion 2' },
              { value: 3, label: 'Evaluacion 3' },
            ]}
          />
          <Input
            label="Ponderacion"
            type="number"
            min="0"
            max="100"
            step="0.01"
            name="ponderacion"
            value={form.ponderacion}
            onChange={handleChange}
          />
          <Input
            label="Nombre"
            name="nombre"
            value={form.nombre}
            onChange={handleChange}
            placeholder="Ejemplo: Primer parcial CUP"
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
        </div>
      </Card>

      <div className="page-header__actions">
        {evaluacion ? (
          <Button type="button" variant="secondary" onClick={onCancel}>
            Cancelar edicion
          </Button>
        ) : null}
        <Button type="submit" disabled={loading}>
          {loading ? 'Guardando...' : evaluacion ? 'Actualizar evaluacion' : 'Crear evaluacion'}
        </Button>
      </div>
    </form>
  )
}
