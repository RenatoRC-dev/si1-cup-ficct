import { httpClient } from '../../../../shared/api/httpClient'

export function getAsignacionesApi() {
  return httpClient.get('/asignaciones')
}

export function getAsignacionesCatalogosApi() {
  return httpClient.get('/asignaciones/catalogos')
}

export function getAsignacionDetalleApi(id) {
  return httpClient.get(`/asignaciones/${id}`)
}

export function createAsignacionApi(payload) {
  return httpClient.post('/asignaciones', payload)
}

export function updateAsignacionApi(id, payload) {
  return httpClient.put(`/asignaciones/${id}`, payload)
}

export function changeEstadoAsignacionApi(id, estado) {
  return httpClient.patch(`/asignaciones/${id}/estado`, { estado })
}

export function getAsignacionesGrupoApi(id) {
  return httpClient.get(`/grupos/${id}/asignaciones`)
}

export function getHorarioDocenteApi(id) {
  return httpClient.get(`/docentes/${id}/horario`)
}

export function getMiHorarioDocenteApi() {
  return httpClient.get('/mi-horario-docente')
}
