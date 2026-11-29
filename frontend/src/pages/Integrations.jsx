import { useState } from 'react'
import api, { errorText } from '../api'
import useFetch from '../useFetch'
import { fmt } from '../format'

export default function Integrations() {
  const health = useFetch('/integrations/health')
  const [status, setStatus] = useState('')
  const outbox = useFetch('/integrations/outbox', status ? { status } : {})
  const logs = useFetch('/integrations/logs')
  const [msg, setMsg] = useState('')

  async function retry(id) {
    try {
      await api.post(`/integrations/outbox/${id}/retry`)
      setMsg(`Ibinalik sa pending ang #${id}.`)
      outbox.reload()
    } catch (err) {
      setMsg(errorText(err))
    }
  }

  return (
    <>
      <header className="page-head">
        <h2>Settings · Integrations</h2>
        <button
          className="secondary"
          onClick={() => {
            health.reload()
            outbox.reload()
            logs.reload()
          }}
        >
          Refresh
        </button>
      </header>

      <section className="card">
        <h3>
          Health ng bawat system{' '}
          {health.data && (
            <small className="muted">
              · INTEGRATION_ENABLED = {health.data.integration_enabled ? 'true' : 'false'}
            </small>
          )}
        </h3>
        {health.error && <div className="alert error">{health.error}</div>}
        <div className="health">
          {health.loading && <span className="muted">Sinusuri…</span>}
          {health.data?.systems.map((s) => (
            <div key={s.system} className={`dot-card ${s.ok ? 'green' : 'red'}`}>
              <span className="dot" />
              <b>{s.system}</b>
              <small>{s.message}</small>
            </div>
          ))}
        </div>
      </section>

      <section className="card">
        <h3>Outbox</h3>
        {msg && <div className="alert ok">{msg}</div>}
        <div className="filters">
          <select value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">Lahat ng status</option>
            <option>pending</option>
            <option>sent</option>
            <option>failed</option>
          </select>
        </div>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Target</th>
              <th>Endpoint</th>
              <th>Reference</th>
              <th>Status</th>
              <th className="num">Attempts</th>
              <th>Next attempt</th>
              <th>Last error</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {outbox.data?.length === 0 && (
              <tr>
                <td colSpan="9" className="muted">
                  Walang laman.
                </td>
              </tr>
            )}
            {outbox.data?.map((o) => (
              <tr key={o.id}>
                <td>{o.id}</td>
                <td>{o.target_system}</td>
                <td>
                  {o.method} {o.endpoint}
                </td>
                <td>{o.reference_number}</td>
                <td>
                  <span className={`badge ${o.status}`}>{o.status}</span>
                </td>
                <td className="num">{o.attempts}</td>
                <td>{fmt(o.next_attempt_at)}</td>
                <td className="err">{o.last_error}</td>
                <td>
                  {o.status === 'failed' && (
                    <button className="link" onClick={() => retry(o.id)}>
                      Retry
                    </button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>

      <section className="card">
        <h3>Huling 100 na integration logs</h3>
        <table>
          <thead>
            <tr>
              <th>Oras</th>
              <th>Direction</th>
              <th>System</th>
              <th>Method</th>
              <th>URL</th>
              <th>Reference</th>
              <th className="num">Status</th>
              <th className="num">ms</th>
              <th>Error</th>
            </tr>
          </thead>
          <tbody>
            {logs.data?.map((l) => (
              <tr key={l.id}>
                <td>{fmt(l.created_at)}</td>
                <td>{l.direction}</td>
                <td>{l.system}</td>
                <td>{l.method}</td>
                <td className="url">{l.url}</td>
                <td>{l.reference_number}</td>
                <td className="num">{l.status_code ?? '—'}</td>
                <td className="num">{l.duration_ms}</td>
                <td className="err">{l.error}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </>
  )
}
