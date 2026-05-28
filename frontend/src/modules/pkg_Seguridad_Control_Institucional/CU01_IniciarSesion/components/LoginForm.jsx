import { useState } from 'react'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Input from '../../../../shared/components/Input'

export default function LoginForm({ onSubmit, loading, error, onForgotPassword }) {
  const [form, setForm] = useState({
    identificador: '',
    password: '',
  })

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
      <div className="badge-list">
        <Badge tone="amber">Administradores</Badge>
        <Badge tone="info">Docentes</Badge>
        <Badge tone="neutral">Autoridades académicas</Badge>
      </div>

      <Input
        label="Usuario o correo"
        name="identificador"
        value={form.identificador}
        onChange={handleChange}
        placeholder="admin o admin@cup.test"
      />
      <Input
        label="Contraseña"
        type="password"
        name="password"
        value={form.password}
        onChange={handleChange}
        placeholder="Ingrese su contraseña"
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      <button type="button" className="auth-link" onClick={onForgotPassword}>
        ¿Olvidaste tu contraseña?
      </button>

      <Button type="submit" disabled={loading}>
        {loading ? 'Ingresando...' : 'Iniciar sesión'}
      </Button>
    </form>
  )
}
