import { httpClient } from '../../../../shared/api/httpClient'

export function loginApi(payload) {
  return httpClient.post('/auth/login', payload, { auth: false })
}
