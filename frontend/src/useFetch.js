import { useCallback, useEffect, useState } from 'react'
import api, { errorText } from './api'

/** Simpleng GET helper: const { data, error, loading, reload } = useFetch('/stock', params) */
export default function useFetch(url, params) {
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)
  const key = JSON.stringify(params || {})

  const reload = useCallback(async () => {
    setLoading(true)
    setError('')
    try {
      const res = await api.get(url, { params: JSON.parse(key) })
      setData(res.data.data)
    } catch (err) {
      setError(errorText(err))
    } finally {
      setLoading(false)
    }
  }, [url, key])

  useEffect(() => {
    reload()
  }, [reload])

  return { data, error, loading, reload }
}
