import { useState } from 'react'
import Button from '../../../../shared/components/Button'
import Input from '../../../../shared/components/Input'

export default function ForgotPasswordForm({ onSubmit, loading, result, error }) {
  const [correo, setCorreo] = useState('')

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({ correo })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Input
        label="Correo registrado"
        name="correo"
        type="email"
        value={correo}
        onChange={(event) => setCorreo(event.target.value)}
        placeholder="admin@cup.test"
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {result && (
        <div className="notice notice--success">
          <p>Se generó una contraseña temporal.</p>
          {result.password_temporal && (
            <p className="temporary-password">{result.password_temporal}</p>
          )}
          <p>{result.mensaje}</p>
        </div>
      )}

      <Button type="submit" disabled={loading}>
        {loading ? 'Generando...' : 'Recuperar contraseña'}
      </Button>
    </form>
  )
}
