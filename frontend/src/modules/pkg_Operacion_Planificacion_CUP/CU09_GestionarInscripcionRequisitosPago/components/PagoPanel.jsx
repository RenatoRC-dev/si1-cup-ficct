import { useEffect, useMemo, useState } from 'react'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'
import PaypalCheckoutButton from './PaypalCheckoutButton'

function buildInitialState() {
  return {
    pasarela_pago_id: '',
    monto: '',
    moneda: 'BOB',
    codigo_transaccion: '',
    referencia_externa: '',
    url_comprobante: '',
    observacion: '',
  }
}

export default function PagoPanel({
  postulante,
  pasarelas,
  onRegistrar,
  onConfirmar,
  onPaypalSuccess,
  loading,
}) {
  const [form, setForm] = useState(buildInitialState)

  useEffect(() => {
    setForm(buildInitialState())
  }, [postulante])

  const pagoPendiente = useMemo(
    () => (postulante?.pagos || []).find((item) => item.estado === 'PENDIENTE') || null,
    [postulante],
  )
  const paypalDisponible = useMemo(
    () => (pasarelas || []).some((item) => {
      const proveedor = item.proveedor?.toUpperCase()
      const nombre = item.nombre?.toUpperCase()
      return proveedor === 'PAYPAL' || nombre?.includes('PAYPAL')
    }),
    [pasarelas],
  )

  function handleChange(event) {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  function handleRegistrar(event) {
    event.preventDefault()
    onRegistrar({
      ...form,
      pasarela_pago_id: Number(form.pasarela_pago_id),
      monto: Number(form.monto),
    })
  }

  return (
    <div className="stack-lg">
      <form className="stack-lg" onSubmit={handleRegistrar}>
        <Card className="card--soft card--padded stack-lg">
          <div className="stack-sm">
            <h3>Registrar pago</h3>
            <p className="page-description">
              El pago queda pendiente hasta que la administracion revise los datos y confirme el registro.
            </p>
          </div>

          <div className="grid-two">
            <Select
              label="Pasarela"
              name="pasarela_pago_id"
              value={form.pasarela_pago_id}
              onChange={handleChange}
              options={(pasarelas || []).map((item) => ({
                value: item.id,
                label: `${item.nombre} - ${item.proveedor}`,
              }))}
            />
            <Input label="Monto" type="number" step="0.01" min="0.01" name="monto" value={form.monto} onChange={handleChange} />
            <Input label="Moneda" name="moneda" value={form.moneda} onChange={handleChange} />
            <Input
              label="Codigo de transaccion"
              name="codigo_transaccion"
              value={form.codigo_transaccion}
              onChange={handleChange}
            />
            <Input
              label="Referencia externa"
              name="referencia_externa"
              value={form.referencia_externa}
              onChange={handleChange}
            />
            <Input
              label="Comprobante"
              name="url_comprobante"
              value={form.url_comprobante}
              onChange={handleChange}
            />
          </div>

          <Input
            as="textarea"
            label="Observacion"
            rows="2"
            name="observacion"
            value={form.observacion}
            onChange={handleChange}
          />
        </Card>

        <Button type="submit" disabled={loading}>
          {loading ? 'Guardando...' : 'Registrar pago'}
        </Button>
      </form>

      <Card className="card--padded stack-lg">
        <div className="stack-sm">
          <h3>Pagos registrados</h3>
          <p className="page-description">
            Revise el ultimo pago pendiente antes de habilitar al postulante.
          </p>
        </div>

        {(postulante?.pagos || []).map((pago) => (
          <Card key={pago.id} className="card--soft card--padded stack-sm">
            <div className="actions">
              <strong>{pago.codigo_transaccion || 'Sin codigo registrado'}</strong>
              <Badge tone={pago.estado === 'CONFIRMADO' ? 'success' : 'warning'}>{pago.estado}</Badge>
            </div>
            <span>Monto: {pago.monto} {pago.moneda}</span>
            <span>Pasarela: {pago.pasarela?.nombre || '-'}</span>
            {pago.estado === 'PENDIENTE' ? (
              <Button
                variant="secondary"
                size="sm"
                onClick={() => onConfirmar({
                  pago_id: pago.id,
                  codigo_transaccion: pago.codigo_transaccion,
                })}
                disabled={loading}
              >
                Confirmar pago
              </Button>
            ) : null}
          </Card>
        ))}

        {!postulante?.pagos?.length ? <p className="feedback">Aun no existen pagos registrados.</p> : null}

        {pagoPendiente && paypalDisponible ? (
          <div className="stack-sm">
            <p className="page-description">
              Pago pendiente detectado: {pagoPendiente.codigo_transaccion || 'Sin codigo registrado'}.
            </p>
            <PaypalCheckoutButton
              pago={pagoPendiente}
              postulante={postulante}
              disabled={loading}
              onSuccess={onPaypalSuccess}
            />
          </div>
        ) : null}
      </Card>
    </div>
  )
}
