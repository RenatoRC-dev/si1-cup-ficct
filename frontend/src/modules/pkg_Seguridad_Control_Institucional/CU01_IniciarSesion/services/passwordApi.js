import { httpClient } from '../../../../shared/api/httpClient'

export function recoverPasswordApi(payload) {
  return httpClient.post('/auth/recuperar-password', payload, { auth: false })
}

export function getPerfilApi() {
  return httpClient.get('/perfil')
}

export function changePasswordApi(payload) {
  return httpClient.patch('/perfil/password', payload)
}
