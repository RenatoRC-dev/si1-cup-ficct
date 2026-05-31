import { useEffect, useState } from 'react'
import Card from '../../../../shared/components/Card'
import PreRegistroPostulanteForm from '../components/PreRegistroPostulanteForm'
import {
  obtenerCatalogosPreRegistro,
  preRegistrarPostulante,
} from '../services/postulantesApi'

export default function PreRegistroPostulantePage() {
  const [catalogos, setCatalogos] = useState({
    gestiones: [],
    carreras: [],
    ciudades: [],
  })
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState(null)

  useEffect(() => {
    async function loadCatalogos() {
      try {
        setLoading(true)
        setError('')
        const response = await obtenerCatalogosPreRegistro()
        setCatalogos(response.data || { gestiones: [], carreras: [], ciudades: [] })
      } catch (loadError) {
        setError(loadError.message)
      } finally {
        setLoading(false)
      }
    }

    loadCatalogos()
  }, [])

  async function handleSubmit(form) {
    try {
      setSaving(true)
      setError('')
      setSuccess(null)
      const response = await preRegistrarPostulante(form)
      setSuccess(response.data)
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <main className="auth-shell">
      <section className="auth-panel">
        <div className="auth-panel__hero">
          <p className="eyebrow eyebrow--light">Universidad Autonoma Gabriel Rene Moreno</p>
          <h1 className="auth-panel__title">Preinscripcion CUP FICCT</h1>
          <p className="auth-panel__subtitle">
            Este formulario registra el interes inicial del postulante y deja la solicitud en estado pendiente.
          </p>
          <div className="auth-tags">
            <span className="auth-tag">Postulantes</span>
            <span className="auth-tag">Sin login</span>
            <span className="auth-tag">Revision posterior</span>
          </div>
          <p className="auth-panel__note">
            La procedencia por ciudad o provincia se usa para organizar reportes academicos futuros.
          </p>
        </div>

        <section className="auth-card stack-lg">
          <div className="auth-card__header">
            <p className="eyebrow">Preinscripcion publica</p>
            <h2>Registro inicial del postulante</h2>
            <p>El codigo de registro aun no se genera en esta etapa.</p>
          </div>

          {error && <p className="feedback feedback--error">{error}</p>}

          {success ? (
            <Card className="card--soft card--padded stack-sm">
              <strong>Preinscripcion registrada</strong>
              <p className="page-description">
                Su solicitud fue registrada correctamente. La administracion validara documentos y pago antes de asignar el codigo oficial.
              </p>
              <p className="page-description">
                Estado actual: {success.estado}. Codigo de registro: {success.codigo_registro ?? 'Aun no generado'}.
              </p>
            </Card>
          ) : null}

          {loading ? (
            <p className="feedback">Cargando catalogos de preinscripcion...</p>
          ) : (
            <PreRegistroPostulanteForm
              catalogos={catalogos}
              onSubmit={handleSubmit}
              loading={saving}
            />
          )}
        </section>
      </section>
    </main>
  )
}
