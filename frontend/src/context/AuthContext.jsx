import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import { api, setUnauthorizedHandler, tokenStore } from '../lib/api'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [ready, setReady] = useState(!tokenStore.get())

  const clear = useCallback(() => {
    tokenStore.clear()
    setUser(null)
  }, [])

  useEffect(() => {
    setUnauthorizedHandler(clear) // token kedaluwarsa / dicabut -> otomatis logout
    if (!tokenStore.get()) return
    api('/auth/me')
      .then((r) => setUser(r.user))
      .catch(clear)
      .finally(() => setReady(true))
  }, [clear])

  const login = async (email, password) => {
    const r = await api('/auth/login', { method: 'POST', body: { email, password } })
    tokenStore.set(r.token)
    setUser(r.user)
    return r.user
  }

  const register = async (payload) => {
    const r = await api('/auth/register', { method: 'POST', body: payload })
    tokenStore.set(r.token)
    setUser(r.user)
    return r.user
  }

  const logout = async () => {
    try {
      await api('/auth/logout', { method: 'POST' })
    } catch {
      /* token mungkin sudah tidak berlaku */
    }
    clear()
  }

  return (
    <AuthContext.Provider value={{ user, ready, login, register, logout, setUser }}>{children}</AuthContext.Provider>
  )
}

export const useAuth = () => useContext(AuthContext)
