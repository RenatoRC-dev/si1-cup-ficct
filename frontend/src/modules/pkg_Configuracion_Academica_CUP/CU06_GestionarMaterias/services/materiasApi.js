import { httpClient } from '../../../../shared/api/httpClient'

export function getMateriasApi() {
  return httpClient.get('/materias')
}

export function getMateriaDetalleApi(id) {
  return httpClient.get(`/materias/${id}`)
}

export function createMateriaApi(payload) {
  return httpClient.post('/materias', payload)
}

export function updateMateriaApi(id, payload) {
  return httpClient.put(`/materias/${id}`, payload)
}

export function changeEstadoMateriaApi(id, estado) {
  return httpClient.patch(`/materias/${id}/estado`, { estado })
}

export function getGestionesMateriaApi() {
  return httpClient.get('/gestiones')
}

export function getMateriasGestionApi(gestionId) {
  return httpClient.get(`/gestiones/${gestionId}/materias`)
}

export function assignMateriaGestionApi(gestionId, payload) {
  return httpClient.post(`/gestiones/${gestionId}/materias`, payload)
}
