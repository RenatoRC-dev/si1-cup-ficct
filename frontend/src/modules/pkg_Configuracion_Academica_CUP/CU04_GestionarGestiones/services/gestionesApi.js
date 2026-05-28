import { httpClient } from '../../../../shared/api/httpClient'

export function getGestionesApi() {
  return httpClient.get('/gestiones')
}

export function getGestionDetalleApi(id) {
  return httpClient.get(`/gestiones/${id}`)
}

export function createGestionApi(payload) {
  return httpClient.post('/gestiones', payload)
}

export function updateGestionApi(id, payload) {
  return httpClient.put(`/gestiones/${id}`, payload)
}

export function activarGestionApi(id) {
  return httpClient.patch(`/gestiones/${id}/activar`, {})
}

export function cerrarGestionApi(id) {
  return httpClient.patch(`/gestiones/${id}/cerrar`, {})
}
