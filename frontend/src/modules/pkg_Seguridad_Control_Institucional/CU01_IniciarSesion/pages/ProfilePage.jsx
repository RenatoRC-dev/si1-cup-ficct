import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import PageHeader from '../../../../shared/components/PageHeader'
import { changePasswordApi, getPerfilApi } from '../services/passwordApi'

export default function ProfilePage() {
  const { actualizarSesion } = useAuth()
  const [perfil, setPerfil] = useState(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [form, setForm] = useState({
    password_actual: '',
    password_nueva: '',
    password_confirmacion: '',
  })

  async function loadPerfil() {
    try {
      setLoading(true)
      setError('')

      const response = await getPerfilApi()
      setPerfil(response.data)
      actualizarSesion(response.data)
    } catch (profileError) {
      setError(profileError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadPerfil()
  }, [])

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  async function handleSubmit(event) {
    event.preventDefault()

    try {
      setSaving(true)
      setError('')
      setSuccess('')

      const response = await changePasswordApi(form)
      setPerfil(response.data)
      actualizarSesion(response.data)
      setSuccess('Contraseña actualizada correctamente.')
      setForm({
        password_actual: '',
        password_nueva: '',
        password_confirmacion: '',
      })
    } catch (changeError) {
      setError(changeError.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Seguridad"
        title="Perfil"
        description="Consulte sus datos básicos y actualice su contraseña."
      />

      {loading ? (
        <p className="feedback">Cargando perfil...</p>
      ) : (
        <div className="grid-two">
          <Card className="stack-lg card--padded">
            <div className="stack-sm">
              <h2>Datos del usuario</h2>
              <p className="page-description">Información asociada a su acceso actual.</p>
            </div>

            {perfil?.usuario?.debe_cambiar_password && (
              <div className="notice notice--warning">
                Ingresó con una contraseña temporal o pendiente de cambio. Actualícela para continuar
                usando el sistema con normalidad.
              </div>
            )}

            <div className="stack-md">
              <div className="profile-row">
                <span>Usuario</span>
                <strong>{perfil?.usuario?.username || '-'}</strong>
              </div>
              <div className="profile-row">
                <span>Nombre completo</span>
                <strong>
                  {perfil?.persona?.nombres} {perfil?.persona?.apellido_paterno} {perfil?.persona?.apellido_materno}
                </strong>
              </div>
              <div className="profile-row">
                <span>Correo</span>
                <strong>{perfil?.persona?.correo || '-'}</strong>
              </div>
              <div className="profile-row">
                <span>Roles activos</span>
                <div className="badge-list">
                  {(perfil?.roles || []).map((role) => (
                    <Badge key={role.id} tone="info">{role.nombre}</Badge>
                  ))}
                </div>
              </div>
            </div>
          </Card>

          <Card className="stack-lg card--padded">
            <div className="stack-sm">
              <h2>Cambiar contraseña</h2>
              <p className="page-description">La nueva contraseña debe tener al menos 8 caracteres.</p>
            </div>

            <form className="stack-lg" onSubmit={handleSubmit}>
              <Input
                label="Contraseña actual"
                name="password_actual"
                type="password"
                value={form.password_actual}
                onChange={handleChange}
              />
              <Input
                label="Nueva contraseña"
                name="password_nueva"
                type="password"
                value={form.password_nueva}
                onChange={handleChange}
              />
              <Input
                label="Confirmar nueva contraseña"
                name="password_confirmacion"
                type="password"
                value={form.password_confirmacion}
                onChange={handleChange}
              />

              {error && <p className="feedback feedback--error">{error}</p>}
              {success && <p className="feedback feedback--success">{success}</p>}

              <Button type="submit" disabled={saving}>
                {saving ? 'Guardando...' : 'Cambiar contraseña'}
              </Button>
            </form>
          </Card>
        </div>
      )}
    </section>
  )
}
