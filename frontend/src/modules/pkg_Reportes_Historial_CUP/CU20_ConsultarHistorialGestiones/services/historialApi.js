import { httpClient } from '../../../../shared/api/httpClient'

export function getHistorialGestionesApi() {
  return httpClient.get('/historial/gestiones')
}

export function getHistorialGestionDetalleApi(gestionId) {
  return httpClient.get(`/historial/gestiones/${gestionId}`)
}

export function postHistorialCompararApi(payload) {
  return httpClient.post('/historial/comparar', payload)
}
