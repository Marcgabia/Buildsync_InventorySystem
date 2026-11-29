import { useState } from 'react'
import Badge from '../components/Badge.jsx'
import Icon from '../components/Icon.jsx'
import useFetch from '../useFetch'
import { fmt } from '../format'

export default function Alerts() {
  const [status, setStatus] = useState('')
  const { data, error, loading, reload } = useFetch('/alerts', status ? { status } : {})

  return (
    <section className="card">
      <div className="toolbar">
        <select value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">All statuses</option>
          <option>Open</option>
          <option>Closed</option>
        </select>
        <span className="muted">
          An alert opens when stock drops to its reorder level and sends a purchase request to Procurement.
        </span>
        <span className="spacer" />
        <button className="btn" onClick={reload}>
          <Icon name="refresh" size={16} /> Refresh
        </button>
      </div>

      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Alert</th>
              <th>SKU</th>
              <th>Warehouse</th>
              <th className="num">Qty at alert</th>
              <th className="num">Reorder level</th>
              <th>Status</th>
              <th>PR number</th>
              <th>Created</th>
              <th>Closed</th>
            </tr>
          </thead>
          <tbody>
            {loading && (
              <tr>
                <td colSpan="9" className="empty">
                  Loading…
                </td>
              </tr>
            )}
            {!loading && data?.length === 0 && (
              <tr>
                <td colSpan="9" className="empty">
                  No alerts.
                </td>
              </tr>
            )}
            {!loading &&
              data?.map((a) => (
                <tr key={a.alert_number}>
                  <td className="mono">{a.alert_number}</td>
                  <td className="mono">{a.sku}</td>
                  <td>{a.warehouse_code}</td>
                  <td className="num">{a.quantity_at_alert}</td>
                  <td className="num">{a.reorder_level}</td>
                  <td>
                    <Badge value={a.status} />
                  </td>
                  <td>{a.pr_number ? <span className="mono">{a.pr_number}</span> : <span className="muted">Awaiting PROC</span>}</td>
                  <td className="muted">{fmt(a.created_at)}</td>
                  <td className="muted">{fmt(a.closed_at)}</td>
                </tr>
              ))}
          </tbody>
        </table>
      </div>
    </section>
  )
}
