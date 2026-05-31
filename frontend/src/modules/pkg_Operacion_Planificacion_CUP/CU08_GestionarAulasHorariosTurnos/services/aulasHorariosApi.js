import { httpClient } from '../../../../shared/api/httpClient'

export function getRecursosAulasHorariosApi() {
  return httpClient.get('/aulas-horarios')
}

export function getDisponibilidadAulasHorariosApi() {
  return httpClient.get('/aulas-horarios/disponibilidad')
}

export function getAulasApi() {
  return httpClient.get('/aulas')
}

export function createAulaApi(payload) {
  return httpClient.post('/aulas', payload)
}

export function updateAulaApi(id, payload) {
  return httpClient.put(`/aulas/${id}`, payload)
}

export function changeEstadoAulaApi(id, estado) {
  return httpClient.patch(`/aulas/${id}/estado`, { estado })
}

export function getTurnosApi() {
  return httpClient.get('/turnos')
}

export function createTurnoApi(payload) {
  return httpClient.post('/turnos', payload)
}

export function changeEstadoTurnoApi(id, estado) {
  return httpClient.patch(`/turnos/${id}/estado`, { estado })
}

export function getBloquesHorariosApi() {
  return httpClient.get('/bloques-horarios')
}

export function createBloqueHorarioApi(payload) {
  return httpClient.post('/bloques-horarios', payload)
}

export function updateBloqueHorarioApi(id, payload) {
  return httpClient.put(`/bloques-horarios/${id}`, payload)
}

export function changeEstadoBloqueHorarioApi(id, estado) {
  return httpClient.patch(`/bloques-horarios/${id}/estado`, { estado })
}
