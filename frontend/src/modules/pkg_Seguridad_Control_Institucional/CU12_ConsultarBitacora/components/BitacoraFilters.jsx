import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'

export default function BitacoraFilters({ filters, onChange, onSubmit, onReset }) {
  function handleChange(event) {
    const { name, value } = event.target
    onChange(name, value)
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit()
  }

  return (
    <Card className="card--padded stack-md">
      <form className="stack-md" onSubmit={handleSubmit}>
      <div className="grid-three">
        <Input
          label="Fecha de inicio"
          type="date"
          name="fecha_inicio"
          value={filters.fecha_inicio}
          onChange={handleChange}
        />
        <Input
          label="Fecha fin"
          type="date"
          name="fecha_fin"
          value={filters.fecha_fin}
          onChange={handleChange}
        />
        <Input
          label="Usuario ID"
          name="usuario_id"
          value={filters.usuario_id}
          onChange={handleChange}
          placeholder="Ej. 1"
        />
        <Input
          label="Accion"
          name="accion"
          value={filters.accion}
          onChange={handleChange}
          placeholder="LOGIN"
        />
        <Input
          label="Modulo"
          name="modulo"
          value={filters.modulo}
          onChange={handleChange}
          placeholder="SEGURIDAD"
        />
        <Input
          label="Tabla afectada"
          name="tabla_afectada"
          value={filters.tabla_afectada}
          onChange={handleChange}
          placeholder="USUARIO"
        />
      </div>

      <div className="actions">
        <Button type="submit">Filtrar</Button>
        <Button type="button" variant="secondary" onClick={onReset}>
          Limpiar
        </Button>
      </div>
      </form>
    </Card>
  )
}
