import { httpClient } from '../../../../shared/api/httpClient'

export function getEvaluacionesApi(params = {}) {
  return httpClient.get('/evaluaciones', { query: params })
}

export function getEvaluacionDetalleApi(id) {
  return httpClient.get(`/evaluaciones/${id}`)
}

export function getEvaluacionesCatalogosApi() {
  return httpClient.get('/evaluaciones/catalogos')
}

export function createEvaluacionApi(payload) {
  return httpClient.post('/evaluaciones', payload)
}

export function updateEvaluacionApi(id, payload) {
  return httpClient.put(`/evaluaciones/${id}`, payload)
}

export function changeEstadoEvaluacionApi(id, estado) {
  return httpClient.patch(`/evaluaciones/${id}/estado`, { estado })
}

export function getCalificacionesApi(params) {
  return httpClient.get('/calificaciones', { query: params })
}

export function saveCalificacionesLoteApi(payload) {
  return httpClient.post('/calificaciones/lote', payload)
}
