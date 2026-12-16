import { createContext, useContext, useEffect, useState } from 'react'
import { api, getToken, setToken } from '../api'

const AuthContext = createContext(null)
export const useAuth = () => useContext(AuthContext)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(Boolean(getToken()))

  // Restaura la sesion si hay token guardado
  useEffect(() => {
    if (!getToken()) return
    api('/me')
      .then(setUser)
      .catch(() => setToken(null))
      .finally(() => setLoading(false))
  }, [])

  const startSession = ({ token, user }) => {
    setToken(token)
    setUser(user)
    return user
  }

  const login = async (email, password) =>
    startSession(await api('/login', { method: 'POST', body: { email, password } }))

  const register = async (form) =>
    startSession(await api('/register', { method: 'POST', body: form }))

  const logout = async () => {
    try {
      await api('/logout', { method: 'POST' })
    } finally {
      setToken(null)
      setUser(null)
    }
  }

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  )
}
