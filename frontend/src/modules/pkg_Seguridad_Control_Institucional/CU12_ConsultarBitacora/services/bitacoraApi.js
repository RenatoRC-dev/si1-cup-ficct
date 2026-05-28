import { httpClient } from '../../../../shared/api/httpClient'

export function getBitacoraApi(filters = {}) {
  return httpClient.get('/bitacora', { query: filters })
}

export function getBitacoraDetalleApi(id) {
  return httpClient.get(`/bitacora/${id}`)
}
