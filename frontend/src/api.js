import axios from 'axios'

// BASAHIN-MUNA.md: gamitin ang import.meta.env.VITE_API_URL bilang base URL.
// Sa Docker, ipinapasa ito ng docker-compose.yml (http://<host>:8000/api).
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

/** Kunin ang mensahe ng error sa B5 format para ipakita sa user. */
export function errorText(err) {
  const body = err.response?.data
  if (!body) return err.message
  const details = Object.values(body.errors || {}).flat()
  return [body.message, ...details.filter((d) => d !== body.message)].join(' • ')
}

export default api
