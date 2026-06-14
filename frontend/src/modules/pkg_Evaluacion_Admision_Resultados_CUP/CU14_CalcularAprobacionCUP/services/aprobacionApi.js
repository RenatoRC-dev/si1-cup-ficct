import { httpClient } from '../../../../shared/api/httpClient'

export function getAprobacionGestionesApi() {
  return httpClient.get('/aprobacion')
}

export function getAprobacionDetalleApi(gestionId) {
  return httpClient.get(`/aprobacion/gestiones/${gestionId}`)
}

export function getAprobacionResultadosApi(gestionId) {
  return httpClient.get(`/aprobacion/gestiones/${gestionId}/resultados`)
}

export function calcularAprobacionApi(payload) {
  return httpClient.post('/aprobacion/calcular', payload)
}
