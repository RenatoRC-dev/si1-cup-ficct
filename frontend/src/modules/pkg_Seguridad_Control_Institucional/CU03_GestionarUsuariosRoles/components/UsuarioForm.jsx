import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildInitialState(usuario) {
  return {
    ci: usuario?.persona?.ci || '',
    nombres: usuario?.persona?.nombres || '',
    apellido_paterno: usuario?.persona?.apellido_paterno || '',
    apellido_materno: usuario?.persona?.apellido_materno || '',
    fecha_nacimiento: usuario?.persona?.fecha_nacimiento
      ? String(usuario.persona.fecha_nacimiento).slice(0, 10)
      : '',
    sexo: usuario?.persona?.sexo || 'M',
    direccion: usuario?.persona?.direccion || '',
    telefono: usuario?.persona?.telefono || '',
    correo: usuario?.persona?.correo || '',
    username: usuario?.username || '',
    password: '',
    debe_cambiar_password: usuario?.debe_cambiar_password ?? true,
    rol_id: usuario?.roles?.[0]?.id || '',
  }
}

export default function UsuarioForm({ usuario, roles, onSubmit, loading }) {
  const [form, setForm] = useState(() => buildInitialState(usuario))

  useEffect(() => {
    setForm(buildInitialState(usuario))
  }, [usuario])

  function handleChange(event) {
    const { name, value, type, checked } = event.target
    setForm((current) => ({
      ...current,
      [name]: type === 'checkbox' ? checked : value,
    }))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit(form)
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos personales</h3>
          <p className="page-description">Información básica de la persona asociada al acceso.</p>
        </div>

        <div className="grid-two">
          <Input label="CI" name="ci" value={form.ci} onChange={handleChange} />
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
          <Input
            label="Fecha de nacimiento"
            type="date"
            name="fecha_nacimiento"
            value={form.fecha_nacimiento}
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
          <Input label="Teléfono" name="telefono" value={form.telefono} onChange={handleChange} />
          <Input label="Correo" name="correo" value={form.correo} onChange={handleChange} />
        </div>

        <Input label="Dirección" name="direccion" value={form.direccion} onChange={handleChange} />
      </Card>

      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Datos de acceso</h3>
          <p className="page-description">Credenciales y rol principal del usuario.</p>
        </div>

        <div className="grid-two">
          <Input label="Username" name="username" value={form.username} onChange={handleChange} />
          <Input
            label={usuario ? 'Nueva contraseña (opcional)' : 'Contraseña'}
            type="password"
            name="password"
            value={form.password}
            onChange={handleChange}
          />
        </div>

        <div className="grid-two">
          <Select
            label="Rol"
            name="rol_id"
            value={form.rol_id}
            onChange={handleChange}
            options={roles.map((rol) => ({
              value: rol.id,
              label: rol.nombre,
            }))}
          />

          <label className="checkbox-field">
            <input
              type="checkbox"
              name="debe_cambiar_password"
              checked={form.debe_cambiar_password}
              onChange={handleChange}
            />
            <span>Debe cambiar contraseña en su siguiente ingreso</span>
          </label>
        </div>
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : usuario ? 'Actualizar usuario' : 'Crear usuario'}
      </Button>
    </form>
  )
}
