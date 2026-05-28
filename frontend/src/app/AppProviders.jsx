import { createContext, useContext, useState } from 'react'
import {
  clearStoredSession,
  readStoredSession,
  writeStoredSession,
} from '../shared/api/httpClient'

const AuthContext = createContext(null)

export function AppProviders({ children }) {
  const [session, setSession] = useState(() => readStoredSession())

  function iniciarSesion(sessionData) {
    setSession(sessionData)
    writeStoredSession(sessionData)
  }

  function cerrarSesionLocal() {
    setSession(null)
    clearStoredSession()
  }

  function actualizarSesion(payload) {
    setSession((current) => {
      if (!current) {
        return current
      }

      const nextSession = {
        ...current,
        ...payload,
      }

      writeStoredSession(nextSession)

      return nextSession
    })
  }

  return (
    <AuthContext.Provider
      value={{
        session,
        usuario: session?.usuario || null,
        persona: session?.persona || null,
        roles: session?.roles || [],
        isAuthenticated: Boolean(session?.token),
        iniciarSesion,
        cerrarSesionLocal,
        actualizarSesion,
      }}
    >
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth debe usarse dentro de AppProviders.')
  }

  return context
}
