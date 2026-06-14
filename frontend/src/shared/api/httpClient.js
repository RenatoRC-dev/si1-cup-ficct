const LOCAL_API_BASE_URL = 'http://127.0.0.1:8000/api'
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || (import.meta.env.DEV ? LOCAL_API_BASE_URL : '/api')
const SESSION_STORAGE_KEY = 'cup_auth_session'

export function readStoredSession() {
  const rawSession = localStorage.getItem(SESSION_STORAGE_KEY)

  if (!rawSession) {
    return null
  }

  try {
    return JSON.parse(rawSession)
  } catch {
    localStorage.removeItem(SESSION_STORAGE_KEY)
    return null
  }
}

export function writeStoredSession(session) {
  localStorage.setItem(SESSION_STORAGE_KEY, JSON.stringify(session))
}

export function clearStoredSession() {
  localStorage.removeItem(SESSION_STORAGE_KEY)
}

function buildQuery(params = {}) {
  const search = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      search.append(key, value)
    }
  })

  const queryString = search.toString()
  return queryString ? `?${queryString}` : ''
}

async function request(path, options = {}) {
  const {
    method = 'GET',
    body,
    headers = {},
    auth = true,
    query,
    responseType = 'json',
  } = options

  const session = readStoredSession()
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData
  const requestHeaders = {
    Accept: 'application/json',
    ...headers,
  }

  if (body !== undefined && !isFormData) {
    requestHeaders['Content-Type'] = 'application/json'
  }

  if (auth && session?.token) {
    requestHeaders.Authorization = `Bearer ${session.token}`
  }

  const response = await fetch(`${API_BASE_URL}${path}${buildQuery(query)}`, {
    method,
    headers: requestHeaders,
    body: body !== undefined ? (isFormData ? body : JSON.stringify(body)) : undefined,
  })

  if (responseType === 'blob') {
    if (response.status === 401) {
      clearStoredSession()
      window.dispatchEvent(new Event('cup:session-expired'))
    }

    if (!response.ok) {
      const payload = await response.json().catch(() => null)
      const error = new Error(payload?.message || 'No se pudo completar la solicitud.')
      error.status = response.status
      error.errors = payload?.errors || null
      throw error
    }

    return {
      blob: await response.blob(),
      headers: response.headers,
      status: response.status,
    }
  }

  const payload = await response.json().catch(() => null)

  if (response.status === 401) {
    clearStoredSession()
    window.dispatchEvent(new Event('cup:session-expired'))
  }

  if (!response.ok || payload?.success === false) {
    const error = new Error(payload?.message || 'No se pudo completar la solicitud.')
    error.status = response.status
    error.errors = payload?.errors || null
    throw error
  }

  return payload
}

export const httpClient = {
  get: (path, options = {}) => request(path, { ...options, method: 'GET' }),
  post: (path, body, options = {}) => request(path, { ...options, method: 'POST', body }),
  put: (path, body, options = {}) => request(path, { ...options, method: 'PUT', body }),
  patch: (path, body, options = {}) => request(path, { ...options, method: 'PATCH', body }),
  download: (path, body, options = {}) => request(path, { ...options, method: 'POST', body, responseType: 'blob' }),
}
