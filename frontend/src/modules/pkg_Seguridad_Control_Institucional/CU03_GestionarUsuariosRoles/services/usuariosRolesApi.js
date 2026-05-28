import { httpClient } from '../../../../shared/api/httpClient'

export function getRolesApi() {
  return httpClient.get('/roles')
}

export function getUsuariosApi() {
  return httpClient.get('/usuarios')
}

export function getUsuarioApi(id) {
  return httpClient.get(`/usuarios/${id}`)
}

export function createUsuarioApi(payload) {
  return httpClient.post('/usuarios', payload)
}

export function updateUsuarioApi(id, payload) {
  return httpClient.put(`/usuarios/${id}`, payload)
}

export function changeEstadoUsuarioApi(id, estado) {
  return httpClient.patch(`/usuarios/${id}/estado`, { estado })
}

export function changeRolUsuarioApi(id, rolId) {
  return httpClient.patch(`/usuarios/${id}/rol`, { rol_id: rolId })
}
