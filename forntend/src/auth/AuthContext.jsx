import { useEffect, useMemo, useState } from 'react'
import api, { getErrorMessage, prepareCsrf } from '../api'
import AuthContext from './auth-context'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [authError, setAuthError] = useState('')
  const [authLoading, setAuthLoading] = useState(true)

  useEffect(() => {
    api.get('/user')
      .then(({ data }) => setUser(data))
      .catch((error) => {
        if (error.response?.status !== 401) {
          setAuthError(getErrorMessage(error, 'Could not verify your sign-in session.'))
        }
      })
      .finally(() => setAuthLoading(false))
  }, [])

  const value = useMemo(() => ({
    user,
    authError,
    authLoading,
    clearAuthError: () => setAuthError(''),
    login: async (credentials) => {
      await prepareCsrf()
      const { data } = await api.post('/patient/login', credentials)
      setUser(data.user)
      setAuthError('')
      return data.user
    },
    register: async (details) => {
      await prepareCsrf()
      const { data } = await api.post('/patient/register', details)
      return data
    },
    updateProfile: async (details) => {
      const { data } = await api.put('/patient/profile', details)
      setUser(data.user)
      return data
    },
    logout: async () => {
      await prepareCsrf()
      await api.post('/logout')
      setUser(null)
    },
  }), [authError, authLoading, user])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
