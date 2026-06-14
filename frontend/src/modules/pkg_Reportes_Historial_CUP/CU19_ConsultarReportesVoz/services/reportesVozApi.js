import { httpClient } from '../../../../shared/api/httpClient'

export function postReporteVozApi({ audio, filtros = {} }) {
  const formData = new FormData()

  formData.append('audio', audio)

  Object.entries(filtros).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
      formData.append(key, value)
    }
  })

  return httpClient.post('/reportes/voz', formData)
}
