import { useState } from 'react'
import useFetch from '../useFetch'
import { fmt } from '../format'

export default function Alerts() {
  const [status, setStatus] = useState('')
  const { data, error, loading, reload } = useFetch('/alerts', status ? { status } : {})

  return (
    <>
      <header className="page-head">
        <h2>Low-stock alerts</h2>
        <button className="secondary" onClick={reload}>
          Refresh
        </button>
      </header>
      <p className="muted">
        Kapag ≤ reorder level ang stock pagkatapos ng bawas, may alert at purchase request papunta sa PROC (sa outbox). Ang PR number
        ay galing sa sagot ng PROC.
      </p>
      <div className="filters">
        <select value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Lahat</option>
          <option>Open</option>
          <option>Closed</option>
        </select>
      </div>
      {error && <div className="alert error">{error}</div>}
      {loading ? (
        <p className="muted">Loading…</p>
      ) : (
        <table>
          <thead>
            <tr>
              <th>Alert #</th>
              <th>SKU</th>
              <th>Warehouse</th>
              <th className="num">Qty noong alert</th>
              <th className="num">Reorder level</th>
              <th>Status</th>
              <th>PR number</th>
              <th>Ginawa</th>
              <th>Closed</th>
            </tr>
          </thead>
          <tbody>
            {data?.length === 0 && (
              <tr>
                <td colSpan="9" className="muted">
                  Wala pang alert.
                </td>
              </tr>
            )}
            {data?.map((a) => (
              <tr key={a.alert_number}>
                <td>{a.alert_number}</td>
                <td>{a.sku}</td>
                <td>{a.warehouse_code}</td>
                <td className="num">{a.quantity_at_alert}</td>
                <td className="num">{a.reorder_level}</td>
                <td>
                  <span className={`badge ${a.status}`}>{a.status}</span>
                </td>
                <td>{a.pr_number || <span className="muted">naghihintay sa PROC</span>}</td>
                <td>{fmt(a.created_at)}</td>
                <td>{fmt(a.closed_at)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </>
  )
}
