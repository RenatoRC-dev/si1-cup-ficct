import { httpClient } from '../../../../shared/api/httpClient'

export function logoutApi() {
  return httpClient.post('/auth/logout')
}
