import { httpClient } from '../../../../shared/api/httpClient'

export function getCarrerasApi() {
  return httpClient.get('/carreras')
}

export function getCarreraDetalleApi(id) {
  return httpClient.get(`/carreras/${id}`)
}

export function createCarreraApi(payload) {
  return httpClient.post('/carreras', payload)
}

export function updateCarreraApi(id, payload) {
  return httpClient.put(`/carreras/${id}`, payload)
}

export function changeEstadoCarreraApi(id, estado) {
  return httpClient.patch(`/carreras/${id}/estado`, { estado })
}

export function getGestionesConfigApi() {
  return httpClient.get('/gestiones')
}

export function getCuposGestionApi(gestionId) {
  return httpClient.get(`/gestiones/${gestionId}/cupos`)
}

export function saveCuposGestionApi(gestionId, payload) {
  return httpClient.post(`/gestiones/${gestionId}/cupos`, payload)
}
