import axios from 'axios'

export const backendUrl = (import.meta.env.VITE_BACKEND_URL || '').replace(/\/$/, '')

const api = axios.create({
  baseURL: backendUrl ? `${backendUrl}/api` : '/api',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

export async function prepareCsrf() {
  await axios.get(`${backendUrl}/sanctum/csrf-cookie`, {
    withCredentials: true,
    withXSRFToken: true,
  })
}

export function getErrorMessage(error, fallback = 'Something went wrong. Please try again.') {
  if (axios.isAxiosError(error)) {
    return error.response?.data?.message ?? fallback
  }

  return fallback
}

export function getFieldErrors(error) {
  if (axios.isAxiosError(error)) {
    return error.response?.data?.errors ?? {}
  }

  return {}
}

export default api
