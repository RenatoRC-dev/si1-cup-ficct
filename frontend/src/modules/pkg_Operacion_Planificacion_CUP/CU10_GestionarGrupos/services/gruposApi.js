import { httpClient } from '../../../../shared/api/httpClient'

export function getGruposApi() {
  return httpClient.get('/grupos')
}

export function getGruposCatalogosApi() {
  return httpClient.get('/grupos/catalogos')
}

export function getGrupoDetalleApi(id) {
  return httpClient.get(`/grupos/${id}`)
}

export function createGrupoApi(payload) {
  return httpClient.post('/grupos', payload)
}

export function updateGrupoApi(id, payload) {
  return httpClient.put(`/grupos/${id}`, payload)
}

export function changeEstadoGrupoApi(id, estado) {
  return httpClient.patch(`/grupos/${id}/estado`, { estado })
}

export function calcularGruposApi(payload) {
  return httpClient.post('/grupos/calcular', payload)
}

export function asignarMateriasGrupoApi(id, payload) {
  return httpClient.post(`/grupos/${id}/materias`, payload)
}

export function asignarPostulantesGrupoApi(id, payload) {
  return httpClient.post(`/grupos/${id}/postulantes`, payload)
}

export function getGrupoPostulantesApi(id) {
  return httpClient.get(`/grupos/${id}/postulantes`)
}
