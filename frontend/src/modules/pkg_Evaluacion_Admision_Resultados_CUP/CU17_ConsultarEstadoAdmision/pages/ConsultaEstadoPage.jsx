import { useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import { consultarEstadoAdmisionApi } from '../services/consultaEstadoApi'

export default function ConsultaEstadoPage() {
  // CU17 no inicia sesion; solo consulta resultados publicados.
  const [form, setForm] = useState({
    codigo_registro: '',
    ci: '',
  })
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [resultado, setResultado] = useState(null)

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  async function handleSubmit(event) {
    event.preventDefault()

    try {
      setLoading(true)
      setError('')
      setResultado(null)

      const response = await consultarEstadoAdmisionApi({
        codigo_registro: form.codigo_registro || null,
        ci: form.ci || null,
      })

      setResultado(response.data || null)
    } catch (consultError) {
      setError(consultError.message)
    } finally {
      setLoading(false)
    }
  }

  return (
    <main className="auth-shell">
      <section className="auth-panel">
        <div className="auth-panel__hero">
          <p className="eyebrow eyebrow--light">Consulta publica</p>
          <h1 className="auth-panel__title">Estado de admision CUP</h1>
          <p className="auth-panel__subtitle">
            Esta consulta publica muestra el resultado final solo cuando la gestion ya fue publicada.
          </p>
          <div className="auth-tags">
            <span className="auth-tag">Sin login</span>
            <span className="auth-tag">Resultado publicado</span>
            <span className="auth-tag">Consulta personal</span>
          </div>
          <p className="auth-panel__note">
            Puede consultar con su codigo de registro, con su CI o con ambos datos.
          </p>
        </div>

        <section className="auth-card stack-lg">
          <div className="auth-card__header">
            <p className="eyebrow">Resultado final</p>
            <h2>Consulta del postulante</h2>
            <p>Si la publicacion aun no fue realizada, el sistema le mostrara un mensaje controlado.</p>
          </div>

          {error && <p className="feedback feedback--error">{error}</p>}

          <form className="stack-lg" onSubmit={handleSubmit}>
            <Card className="card--soft card--padded stack-lg">
              <div className="stack-sm">
                <h3>Datos de busqueda</h3>
                <p className="page-description">
                  Ingrese al menos uno de los dos datos para consultar su estado de admision.
                </p>
              </div>

              <div className="grid-two">
                <Input
                  label="Codigo de registro"
                  name="codigo_registro"
                  value={form.codigo_registro}
                  onChange={handleChange}
                />
                <Input
                  label="CI"
                  name="ci"
                  value={form.ci}
                  onChange={handleChange}
                />
              </div>
            </Card>

            <Button type="submit" disabled={loading}>
              {loading ? 'Consultando...' : 'Consultar estado'}
            </Button>
          </form>

          {resultado ? (
            <Card className="card--soft card--padded stack-lg">
              <div className="stack-sm">
                <h3>{resultado.postulante}</h3>
                <p className="page-description">
                  Resultado publicado para la gestion {resultado.gestion?.codigo} - {resultado.gestion?.nombre}.
                </p>
              </div>

              <div className="grid-two">
                <p><strong>Codigo de registro:</strong> {resultado.codigo_registro}</p>
                <p><strong>Estado de admision:</strong> {resultado.estado_admision}</p>
                <p><strong>Carrera admitida:</strong> {resultado.carrera_admitida || 'No corresponde'}</p>
                <p><strong>Opcion de admision:</strong> {resultado.opcion_admision}</p>
                <p><strong>Puntaje de admision:</strong> {resultado.puntaje_admision}</p>
                <p><strong>Orden de merito:</strong> {resultado.orden_merito ?? 'No aplica'}</p>
                <p><strong>Observacion:</strong> {resultado.observacion || 'Sin observacion'}</p>
                <p><strong>Publicado en:</strong> {resultado.publicado_en || 'Sin fecha'}</p>
              </div>
            </Card>
          ) : null}
        </section>
      </section>
    </main>
  )
}
