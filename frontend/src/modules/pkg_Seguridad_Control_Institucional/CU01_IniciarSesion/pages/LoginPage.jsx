import { useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import { navigate } from '../../../../app/router'
import Button from '../../../../shared/components/Button'
import Modal from '../../../../shared/components/Modal'
import AuthLayout from '../../../../shared/layout/AuthLayout'
import ForgotPasswordForm from '../components/ForgotPasswordForm'
import LoginForm from '../components/LoginForm'
import { loginApi } from '../services/authApi'
import { recoverPasswordApi } from '../services/passwordApi'

export default function LoginPage() {
  const { iniciarSesion } = useAuth()
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [recoveryOpen, setRecoveryOpen] = useState(false)
  const [recoveryLoading, setRecoveryLoading] = useState(false)
  const [recoveryError, setRecoveryError] = useState('')
  const [recoveryResult, setRecoveryResult] = useState(null)

  async function handleLogin(credentials) {
    try {
      setLoading(true)
      setError('')

      const response = await loginApi(credentials)
      iniciarSesion(response.data)
      navigate(response.data.usuario?.debe_cambiar_password ? '/perfil' : '/dashboard')
    } catch (loginError) {
      setError(loginError.message)
    } finally {
      setLoading(false)
    }
  }

  async function handleRecover(payload) {
    try {
      setRecoveryLoading(true)
      setRecoveryError('')
      setRecoveryResult(null)

      const response = await recoverPasswordApi(payload)
      setRecoveryResult(response.data)
    } catch (recoverError) {
      setRecoveryError(recoverError.message)
    } finally {
      setRecoveryLoading(false)
    }
  }

  return (
    <AuthLayout>
      <LoginForm
        onSubmit={handleLogin}
        loading={loading}
        error={error}
        onForgotPassword={() => setRecoveryOpen(true)}
      />

      <div className="stack-sm">
        <p className="page-description">
          Si es postulante nuevo, primero debe dejar su preinscripcion publica.
        </p>
        <Button variant="secondary" onClick={() => navigate('/preinscripcion')}>
          Preinscripcion de postulante
        </Button>
      </div>

      <Modal
        open={recoveryOpen}
        title="Recuperar contraseña"
        onClose={() => {
          setRecoveryOpen(false)
          setRecoveryError('')
          setRecoveryResult(null)
        }}
      >
        <ForgotPasswordForm
          onSubmit={handleRecover}
          loading={recoveryLoading}
          result={recoveryResult}
          error={recoveryError}
        />
      </Modal>
    </AuthLayout>
  )
}
