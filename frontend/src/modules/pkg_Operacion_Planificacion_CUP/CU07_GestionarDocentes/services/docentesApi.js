import { httpClient } from '../../../../shared/api/httpClient'

export function getDocentesApi() {
  return httpClient.get('/docentes')
}

export function getDocentesCatalogosApi() {
  return httpClient.get('/docentes/catalogos')
}

export function getDocenteDetalleApi(id) {
  return httpClient.get(`/docentes/${id}`)
}

export function createDocenteApi(payload) {
  return httpClient.post('/docentes', payload)
}

export function updateDocenteApi(id, payload) {
  return httpClient.put(`/docentes/${id}`, payload)
}

export function changeEstadoDocenteApi(id, estado) {
  return httpClient.patch(`/docentes/${id}/estado`, { estado })
}

export function savePerfilAcademicoApi(id, payload) {
  return httpClient.post(`/docentes/${id}/perfil-academico`, payload)
}

export function saveContratacionApi(id, payload) {
  return httpClient.post(`/docentes/${id}/contratacion`, payload)
}
