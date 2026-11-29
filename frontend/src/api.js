import axios from 'axios'

// The API base URL comes from VITE_API_URL (set by docker-compose.yml at build time).
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('inv_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401 && !err.config.url.endsWith('/login')) {
      localStorage.removeItem('inv_token')
      localStorage.removeItem('inv_user')
      window.location.href = '/login'
    }
    return Promise.reject(err)
  },
)

/** Build a readable message from an API error (B5 format). */
export function errorText(err) {
  const body = err.response?.data
  if (!body) return err.message
  const details = Object.values(body.errors || {}).flat()
  return [body.message, ...details.filter((d) => d !== body.message)].join(' • ')
}

export default api
