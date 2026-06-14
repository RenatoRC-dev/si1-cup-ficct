import { httpClient } from '../../../../shared/api/httpClient'

export function crearOrdenPaypalApi(payload) {
  return httpClient.post('/pagos/paypal/crear-orden', payload)
}

export function capturarOrdenPaypalApi(payload) {
  return httpClient.post('/pagos/paypal/capturar-orden', payload)
}
