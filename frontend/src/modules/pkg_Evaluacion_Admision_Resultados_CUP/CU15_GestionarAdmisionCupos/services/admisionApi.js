import { httpClient } from '../../../../shared/api/httpClient'

export function getAdmisionGestionesApi() {
  return httpClient.get('/admision')
}

export function getAdmisionDetalleApi(gestionId) {
  return httpClient.get(`/admision/gestiones/${gestionId}`)
}

export function asignarAdmisionApi(payload) {
  return httpClient.post('/admision/asignar', payload)
}

export function getAdmisionResultadosApi(gestionId) {
  return httpClient.get(`/admision/gestiones/${gestionId}/resultados`)
}
