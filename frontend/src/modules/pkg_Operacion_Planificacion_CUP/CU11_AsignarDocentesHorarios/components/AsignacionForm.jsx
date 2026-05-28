import { useEffect, useMemo, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(asignacion) {
  return {
    grupo_id: asignacion?.grupo?.id ? String(asignacion.grupo.id) : '',
    grupo_materia_id: asignacion?.grupo_materia?.id ? String(asignacion.grupo_materia.id) : '',
    docente_gestion_id: asignacion?.docente_gestion_id ? String(asignacion.docente_gestion_id) : '',
    aula_id: asignacion?.aula?.id ? String(asignacion.aula.id) : '',
    bloque_horario_id: asignacion?.bloque_horario?.id ? String(asignacion.bloque_horario.id) : '',
    dia_semana: asignacion?.dia_semana ? String(asignacion.dia_semana) : '',
    fecha_inicio: asignacion?.fecha_inicio || '',
    fecha_fin: asignacion?.fecha_fin || '',
  }
}

export default function AsignacionForm({ asignacion, catalogos, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(asignacion))

  useEffect(() => {
    setForm(buildInitialState(asignacion))
  }, [asignacion])

  const grupoSeleccionado = useMemo(
    () => (catalogos.grupos || []).find((item) => String(item.id) === form.grupo_id) || null,
    [catalogos.grupos, form.grupo_id],
  )

  const docentesGestion = useMemo(
    () => (catalogos.docentes_gestion || []).filter((item) => String(item.gestion_id) === String(grupoSeleccionado?.gestion_id || '')),
    [catalogos.docentes_gestion, grupoSeleccionado],
  )

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({
      ...current,
      [name]: value,
      ...(name === 'grupo_id' ? { grupo_materia_id: '', docente_gestion_id: '' } : {}),
    }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      grupo_id: Number(form.grupo_id),
      grupo_materia_id: Number(form.grupo_materia_id),
      docente_gestion_id: Number(form.docente_gestion_id),
      aula_id: Number(form.aula_id),
      bloque_horario_id: Number(form.bloque_horario_id),
      dia_semana: Number(form.dia_semana),
      fecha_inicio: form.fecha_inicio || null,
      fecha_fin: form.fecha_fin || null,
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Asignacion academica</h3>
          <p className="page-description">El backend valida contratacion, compatibilidad, cupo docente y cruces de horario.</p>
        </div>

        <div className="grid-two">
          <Select
            label="Grupo"
            name="grupo_id"
            value={form.grupo_id}
            onChange={handleChange}
            options={(catalogos.grupos || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Materia del grupo"
            name="grupo_materia_id"
            value={form.grupo_materia_id}
            onChange={handleChange}
            options={(grupoSeleccionado?.grupo_materias || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} - ${item.nombre}`,
            }))}
          />
          <Select
            label="Docente contratado"
            name="docente_gestion_id"
            value={form.docente_gestion_id}
            onChange={handleChange}
            options={docentesGestion.map((item) => ({
              value: item.id,
              label: item.nombre_completo,
            }))}
          />
          <Select
            label="Aula"
            name="aula_id"
            value={form.aula_id}
            onChange={handleChange}
            options={(catalogos.aulas || []).map((item) => ({
              value: item.id,
              label: `${item.codigo} (${item.capacidad})`,
            }))}
          />
          <Select
            label="Bloque horario"
            name="bloque_horario_id"
            value={form.bloque_horario_id}
            onChange={handleChange}
            options={(catalogos.bloques_horarios || []).map((item) => ({
              value: item.id,
              label: `${item.turno?.nombre || 'Turno'} - ${item.nombre} ${item.hora_inicio}-${item.hora_fin}`,
            }))}
          />
          <Select
            label="Dia de semana"
            name="dia_semana"
            value={form.dia_semana}
            onChange={handleChange}
            options={[
              { value: 1, label: 'Lunes' },
              { value: 2, label: 'Martes' },
              { value: 3, label: 'Miercoles' },
              { value: 4, label: 'Jueves' },
              { value: 5, label: 'Viernes' },
              { value: 6, label: 'Sabado' },
              { value: 7, label: 'Domingo' },
            ]}
          />
          <Input label="Fecha inicio" type="date" name="fecha_inicio" value={form.fecha_inicio} onChange={handleChange} />
          <Input label="Fecha fin" type="date" name="fecha_fin" value={form.fecha_fin} onChange={handleChange} />
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : asignacion ? 'Actualizar asignacion' : 'Registrar asignacion'}
      </Button>
    </form>
  )
}
