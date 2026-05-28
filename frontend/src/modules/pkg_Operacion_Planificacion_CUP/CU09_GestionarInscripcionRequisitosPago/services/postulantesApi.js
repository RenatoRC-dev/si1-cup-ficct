import { httpClient } from '../../../../shared/api/httpClient'

export function getPostulantesApi() {
  return httpClient.get('/postulantes')
}

export function obtenerCatalogosPreRegistro() {
  return httpClient.get('/postulantes/pre-registro/catalogos', { auth: false })
}

export function preRegistrarPostulante(payload) {
  return httpClient.post('/postulantes/pre-registro', payload, { auth: false })
}

export function getPostulantesCatalogosApi() {
  return httpClient.get('/postulantes/catalogos')
}

export function getPostulanteDetalleApi(id) {
  return httpClient.get(`/postulantes/${id}`)
}

export function createPostulanteApi(payload) {
  return httpClient.post('/postulantes', payload)
}

export function updatePostulanteApi(id, payload) {
  return httpClient.put(`/postulantes/${id}`, payload)
}

export function saveRequisitosPostulanteApi(id, payload) {
  return httpClient.post(`/postulantes/${id}/requisitos`, payload)
}

export function registerPagoPostulanteApi(id, payload) {
  return httpClient.post(`/postulantes/${id}/pago`, payload)
}

export function confirmPagoPostulanteApi(id, payload) {
  return httpClient.patch(`/postulantes/${id}/pago/confirmar`, payload)
}

export function habilitarPostulanteApi(id, payload = {}) {
  return httpClient.post(`/postulantes/${id}/habilitar`, payload)
}
