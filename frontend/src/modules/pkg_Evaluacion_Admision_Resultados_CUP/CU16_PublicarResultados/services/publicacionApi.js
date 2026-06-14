import { httpClient } from '../../../../shared/api/httpClient'

export function getPublicacionGestionesApi() {
  return httpClient.get('/publicacion')
}

export function getPublicacionDetalleApi(gestionId) {
  return httpClient.get(`/publicacion/gestiones/${gestionId}`)
}

export function publicarResultadosApi(payload) {
  return httpClient.post('/publicacion/publicar', payload)
}
