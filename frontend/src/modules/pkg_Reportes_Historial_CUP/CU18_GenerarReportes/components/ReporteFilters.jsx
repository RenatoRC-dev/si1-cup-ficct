import Button from '../../../../shared/components/Button'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

export default function ReporteFilters({
  filtros,
  catalogos,
  onChange,
  onSubmit,
  loading = false,
}) {
  return (
    <form
      className="stack-md"
      onSubmit={(event) => {
        event.preventDefault()
        onSubmit?.()
      }}
    >
      <div className="grid-three">
        <Select
          label="Gestion"
          value={filtros.gestion_id}
          onChange={(event) => onChange('gestion_id', event.target.value)}
          options={(catalogos.gestiones || []).map((item) => ({
            value: item.id,
            label: `${item.codigo} - ${item.nombre}`,
          }))}
        />
        <Select
          label="Carrera"
          value={filtros.carrera_id}
          onChange={(event) => onChange('carrera_id', event.target.value)}
          options={(catalogos.carreras || []).map((item) => ({
            value: item.id,
            label: item.nombre,
          }))}
        />
        <Select
          label="Grupo"
          value={filtros.grupo_id}
          onChange={(event) => onChange('grupo_id', event.target.value)}
          options={(catalogos.grupos || []).map((item) => ({
            value: item.id,
            label: `${item.codigo} - ${item.nombre}`,
          }))}
        />
      </div>

      <div className="grid-three">
        <Select
          label="Materia"
          value={filtros.materia_id}
          onChange={(event) => onChange('materia_id', event.target.value)}
          options={(catalogos.materias || []).map((item) => ({
            value: item.id,
            label: item.nombre,
          }))}
        />
        <Select
          label="Sexo"
          value={filtros.sexo}
          onChange={(event) => onChange('sexo', event.target.value)}
          options={(catalogos.sexos || []).map((item) => ({
            value: item.value,
            label: item.label,
          }))}
        />
        <Select
          label="Ciudad"
          value={filtros.ciudad_id}
          onChange={(event) => onChange('ciudad_id', event.target.value)}
          options={(catalogos.ciudades || []).map((item) => ({
            value: item.id,
            label: item.nombre,
          }))}
        />
      </div>

      <div className="grid-three">
        <Select
          label="Dia"
          value={filtros.dia_semana}
          onChange={(event) => onChange('dia_semana', event.target.value)}
          options={(catalogos.dias_semana || []).map((item) => ({
            value: item.value,
            label: item.label,
          }))}
        />
        <Select
          label="Turno"
          value={filtros.turno_id}
          onChange={(event) => onChange('turno_id', event.target.value)}
          options={(catalogos.turnos || []).map((item) => ({
            value: item.id,
            label: item.nombre,
          }))}
        />
        <Select
          label="Bloque"
          value={filtros.bloque_horario_id}
          onChange={(event) => onChange('bloque_horario_id', event.target.value)}
          options={(catalogos.bloques_horarios || []).map((item) => ({
            value: item.id,
            label: item.nombre,
          }))}
        />
      </div>

      <div className="grid-three">
        <Input
          label="Estado"
          value={filtros.estado}
          onChange={(event) => onChange('estado', event.target.value)}
          placeholder="Ejemplo: HABILITADO"
        />
        <Input
          label="Limite"
          type="number"
          min="1"
          max="200"
          value={filtros.limit}
          onChange={(event) => onChange('limit', event.target.value)}
        />
      </div>

      <div className="page-actions">
        <Button type="submit" disabled={loading}>
          {loading ? 'Actualizando...' : 'Aplicar filtros'}
        </Button>
      </div>
    </form>
  )
}
