import { useEffect, useRef, useState } from 'react'
import { capturarOrdenPaypalApi, crearOrdenPaypalApi } from '../services/paypalPagoApi'

const PAYPAL_CLIENT_ID = import.meta.env.VITE_PAYPAL_CLIENT_ID
const PAYPAL_CURRENCY = import.meta.env.VITE_PAYPAL_CURRENCY || 'USD'

function loadPaypalSdk() {
  return new Promise((resolve, reject) => {
    if (window.paypal?.Buttons) {
      resolve(window.paypal)
      return
    }

    const existing = document.querySelector('script[data-paypal-sdk="cup-paypal"]')

    if (existing) {
      existing.addEventListener('load', () => resolve(window.paypal))
      existing.addEventListener('error', () => reject(new Error('No se pudo cargar el SDK de PayPal.')))
      return
    }

    const script = document.createElement('script')
    script.src = `https://www.paypal.com/sdk/js?client-id=${encodeURIComponent(PAYPAL_CLIENT_ID)}&currency=${encodeURIComponent(PAYPAL_CURRENCY)}`
    script.async = true
    script.dataset.paypalSdk = 'cup-paypal'
    script.onload = () => resolve(window.paypal)
    script.onerror = () => reject(new Error('No se pudo cargar el SDK de PayPal.'))
    document.body.appendChild(script)
  })
}

export default function PaypalCheckoutButton({
  pago,
  postulante,
  disabled,
  onSuccess,
}) {
  // El frontend solo muestra el boton; la confirmacion real se valida en backend.
  const containerRef = useRef(null)
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let cancelled = false

    if (!PAYPAL_CLIENT_ID) {
      setLoading(false)
      setError('Falta configurar VITE_PAYPAL_CLIENT_ID en el frontend.')
      return undefined
    }

    if (!pago?.id || disabled) {
      setLoading(false)
      return undefined
    }

    setLoading(true)
    setError('')
    setMessage('')

    loadPaypalSdk()
      .then((paypal) => {
        if (cancelled || !containerRef.current || !paypal?.Buttons) {
          return
        }

        containerRef.current.innerHTML = ''

        paypal.Buttons({
          style: {
            layout: 'vertical',
            shape: 'rect',
            label: 'paypal',
          },
          createOrder: async () => {
            setError('')
            setMessage('Creando orden PayPal...')

            const response = await crearOrdenPaypalApi({
              pago_id: pago.id,
              postulante_id: postulante?.id,
              codigo_registro: postulante?.codigo_registro || undefined,
              ci: postulante?.persona?.ci || undefined,
            })

            setMessage('Orden PayPal creada. Puede aprobar el pago.')
            return response.data.order_id
          },
          onApprove: async (data) => {
            setError('')
            setMessage('Confirmando pago en backend...')

            const response = await capturarOrdenPaypalApi({
              pago_id: pago.id,
              order_id: data.orderID,
              postulante_id: postulante?.id,
              codigo_registro: postulante?.codigo_registro || undefined,
            })

            setMessage(response.data?.mensaje || 'Pago confirmado correctamente.')
            await onSuccess?.(response.data)
          },
          onError: (paypalError) => {
            setError(paypalError?.message || 'No se pudo completar el pago con PayPal.')
            setMessage('')
          },
          onCancel: () => {
            setMessage('El pago fue cancelado por el usuario.')
          },
        }).render(containerRef.current)

        setLoading(false)
      })
      .catch((sdkError) => {
        if (!cancelled) {
          setError(sdkError.message)
          setLoading(false)
        }
      })

    return () => {
      cancelled = true
      if (containerRef.current) {
        containerRef.current.innerHTML = ''
      }
    }
  }, [disabled, pago?.id, postulante?.codigo_registro, postulante?.id, postulante?.persona?.ci, onSuccess])

  if (!pago?.id) {
    return null
  }

  return (
    <div className="stack-sm">
      <div className="selection-summary">
        <div className="selection-summary__meta">
          <strong>PayPal Sandbox</strong>
          <span className="page-description">Monto: {pago.monto} {PAYPAL_CURRENCY}</span>
        </div>
      </div>

      {loading ? <p className="feedback">Cargando boton PayPal...</p> : null}
      {error ? <p className="feedback feedback--error">{error}</p> : null}
      {message ? <p className="feedback feedback--success">{message}</p> : null}

      <div ref={containerRef} />
    </div>
  )
}
