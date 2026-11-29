import { createContext, useContext, useState } from 'react'
import api from './api'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    const raw = localStorage.getItem('inv_user')
    return raw ? JSON.parse(raw) : null
  })

  async function login(email, password) {
    const { data } = await api.post('/login', { email, password })
    localStorage.setItem('inv_token', data.data.token)
    localStorage.setItem('inv_user', JSON.stringify(data.data.user))
    setUser(data.data.user)
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch {
      /* ignore: the token is removed locally anyway */
    }
    localStorage.removeItem('inv_token')
    localStorage.removeItem('inv_user')
    setUser(null)
  }

  const can = (...roles) => !!user && roles.includes(user.role)

  return <AuthContext.Provider value={{ user, login, logout, can }}>{children}</AuthContext.Provider>
}

// eslint-disable-next-line react-refresh/only-export-components
export const useAuth = () => useContext(AuthContext)
