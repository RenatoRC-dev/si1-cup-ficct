import { httpClient } from '../../../../shared/api/httpClient'

export function getReportesDashboardApi(params = {}) {
  return httpClient.get('/reportes/dashboard', { query: params })
}

export function getReportesCatalogosApi(params = {}) {
  return httpClient.get('/reportes/catalogos', { query: params })
}

export function getReporteAcademicoApi(params = {}) {
  return httpClient.get('/reportes/academico', { query: params })
}

export function getReporteAdministrativoApi(params = {}) {
  return httpClient.get('/reportes/administrativo', { query: params })
}

export function postReporteDinamicoApi(payload) {
  return httpClient.post('/reportes/dinamico', payload)
}

export function exportarReporteApi(payload) {
  return httpClient.download('/reportes/exportar', payload)
}
