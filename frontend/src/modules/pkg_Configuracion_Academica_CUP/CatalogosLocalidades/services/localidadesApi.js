import { httpClient } from '../../../../shared/api/httpClient'

export function getLocalidadesApi() {
  return httpClient.get('/localidades')
}

export function getLocalidadesCatalogosApi() {
  return httpClient.get('/localidades/catalogos')
}

export function createLocalidadApi(payload) {
  return httpClient.post('/localidades', payload)
}

export function updateLocalidadApi(id, payload) {
  return httpClient.put(`/localidades/${id}`, payload)
}

export function changeEstadoLocalidadApi(id, estado) {
  return httpClient.patch(`/localidades/${id}/estado`, { estado })
}
