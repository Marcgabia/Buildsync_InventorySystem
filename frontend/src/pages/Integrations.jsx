import { useState } from 'react'
import api, { errorText } from '../api'
import Badge from '../components/Badge.jsx'
import Icon from '../components/Icon.jsx'
import { useToast } from '../components/Toast.jsx'
import useFetch from '../useFetch'
import { fmt } from '../format'

export default function Integrations() {
  const notify = useToast()
  const health = useFetch('/integrations/health')
  const [status, setStatus] = useState('')
  const outbox = useFetch('/integrations/outbox', status ? { status } : {})
  const logs = useFetch('/integrations/logs')

  async function retry(id) {
    try {
      await api.post(`/integrations/outbox/${id}/retry`)
      notify(`Outbox #${id} moved back to pending.`)
      outbox.reload()
    } catch (err) {
      notify(errorText(err), 'error')
    }
  }

  function refreshAll() {
    health.reload()
    outbox.reload()
    logs.reload()
  }

  return (
    <>
      <section className="card">
        <div className="card-head">
          <h3>System health</h3>
          <div className="row-gap">
            {health.data && (
              <Badge
                value={`Integration ${health.data.integration_enabled ? 'enabled' : 'disabled'}`}
                tone={health.data.integration_enabled ? 'green' : 'amber'}
              />
            )}
            <button className="btn" onClick={refreshAll}>
              <Icon name="refresh" size={16} /> Refresh
            </button>
          </div>
        </div>
        {health.error && <div className="alert error">{health.error}</div>}
        <div className="health">
          {health.loading && <span className="muted">Checking…</span>}
          {health.data?.systems.map((s) => (
            <div key={s.system} className={`health-card ${s.ok ? 'up' : 'down'}`}>
              <span className="dot" />
              <div>
                <strong>{s.system}</strong>
                <small>{s.message}</small>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="card">
        <div className="card-head">
          <h3>Outbox</h3>
          <select value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">All statuses</option>
            <option>pending</option>
            <option>sent</option>
            <option>failed</option>
          </select>
        </div>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Target</th>
                <th>Request</th>
                <th>Reference</th>
                <th>Status</th>
                <th className="num">Attempts</th>
                <th>Next attempt</th>
                <th>Last error</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {outbox.data?.length === 0 && (
                <tr>
                  <td colSpan="9" className="empty">
                    The outbox is empty.
                  </td>
                </tr>
              )}
              {outbox.data?.map((o) => (
                <tr key={o.id}>
                  <td>{o.id}</td>
                  <td>{o.target_system}</td>
                  <td className="mono">
                    {o.method} {o.endpoint}
                  </td>
                  <td className="mono">{o.reference_number}</td>
                  <td>
                    <Badge value={o.status} />
                  </td>
                  <td className="num">{o.attempts}</td>
                  <td className="muted">{fmt(o.next_attempt_at)}</td>
                  <td className="text-danger small">{o.last_error}</td>
                  <td className="actions-cell">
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
        </div>
      </section>

      <section className="card">
        <div className="card-head">
          <h3>Recent integration logs</h3>
          <span className="muted">Latest 100 requests</span>
        </div>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Time</th>
                <th>Direction</th>
                <th>System</th>
                <th>Request</th>
                <th>Reference</th>
                <th className="num">Status</th>
                <th className="num">ms</th>
                <th>Error</th>
              </tr>
            </thead>
            <tbody>
              {logs.data?.length === 0 && (
                <tr>
                  <td colSpan="8" className="empty">
                    No requests logged yet.
                  </td>
                </tr>
              )}
              {logs.data?.map((l) => (
                <tr key={l.id}>
                  <td className="muted">{fmt(l.created_at)}</td>
                  <td>
                    <Badge value={l.direction === 'in' ? 'Inbound' : 'Outbound'} tone={l.direction === 'in' ? 'blue' : 'gray'} />
                  </td>
                  <td>{l.system}</td>
                  <td className="mono url">
                    {l.method} {l.url}
                  </td>
                  <td className="mono">{l.reference_number}</td>
                  <td className="num">{l.status_code ?? '—'}</td>
                  <td className="num">{l.duration_ms}</td>
                  <td className="text-danger small">{l.error}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
    </>
  )
}
