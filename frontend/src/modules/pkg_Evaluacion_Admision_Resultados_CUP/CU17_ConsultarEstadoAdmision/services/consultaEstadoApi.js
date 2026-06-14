import { httpClient } from '../../../../shared/api/httpClient'

export function consultarEstadoAdmisionApi(payload) {
  return httpClient.post('/consulta-estado-admision', payload, { auth: false })
}
