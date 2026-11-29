import { useState } from 'react'
import Badge from '../components/Badge.jsx'
import useFetch from '../useFetch'
import { clean, fmt } from '../format'

const TYPES = [
  'SALE_OUT',
  'SALE_RETURN',
  'PURCHASE_IN',
  'SUPPLIER_RETURN_OUT',
  'OPENING_BALANCE',
  'ADJUSTMENT_IN',
  'ADJUSTMENT_OUT',
  'TRANSFER_OUT',
  'TRANSFER_IN',
]

export default function Movements() {
  const [f, setF] = useState({ movement_type: '', source_system: '', reference_number: '', sku: '', date_from: '', date_to: '', page: 1 })
  const { data, error, loading } = useFetch('/movements', clean(f))
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value, page: 1 })
  const meta = data?.meta

  return (
    <section className="card">
      <div className="toolbar">
        <select value={f.movement_type} onChange={set('movement_type')}>
          <option value="">All types</option>
          {TYPES.map((t) => (
            <option key={t}>{t}</option>
          ))}
        </select>
        <select value={f.source_system} onChange={set('source_system')}>
          <option value="">All sources</option>
          <option>CRM</option>
          <option>PROC</option>
          <option>INV</option>
        </select>
        <input placeholder="Reference number" value={f.reference_number} onChange={set('reference_number')} />
        <input placeholder="SKU" value={f.sku} onChange={set('sku')} className="narrow" />
        <label className="inline">
          From <input type="date" value={f.date_from} onChange={set('date_from')} />
        </label>
        <label className="inline">
          To <input type="date" value={f.date_to} onChange={set('date_to')} />
        </label>
      </div>

      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Movement</th>
              <th>Date</th>
              <th>Type</th>
              <th>Source</th>
              <th>Reference</th>
              <th>Warehouse</th>
              <th>Items (before → after)</th>
              <th>By</th>
            </tr>
          </thead>
          <tbody>
            {loading && (
              <tr>
                <td colSpan="8" className="empty">
                  Loading…
                </td>
              </tr>
            )}
            {!loading &&
              data?.items.map((m) => (
                <tr key={m.movement_number}>
                  <td className="mono">{m.movement_number}</td>
                  <td className="muted">{fmt(m.created_at)}</td>
                  <td>
                    <Badge value={m.movement_type} tone={m.movement_type.endsWith('_OUT') ? 'red' : 'green'} />
                  </td>
                  <td>{m.source_system}</td>
                  <td className="mono">{m.reference_number}</td>
                  <td>{m.warehouse_code}</td>
                  <td>
                    {m.items.map((i) => (
                      <div key={i.sku} className="item-line">
                        <span className="mono">{i.sku}</span> × {i.quantity}{' '}
                        <span className="muted">
                          ({i.quantity_before} → {i.quantity_after})
                        </span>
                      </div>
                    ))}
                  </td>
                  <td>{m.performed_by || <span className="muted">—</span>}</td>
                </tr>
              ))}
            {!loading && data?.items.length === 0 && (
              <tr>
                <td colSpan="8" className="empty">
                  No movements match the filters.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {meta && meta.last_page > 1 && (
        <div className="pager">
          <button className="btn" disabled={meta.current_page <= 1} onClick={() => setF({ ...f, page: meta.current_page - 1 })}>
            ‹ Previous
          </button>
          <span className="muted">
            Page {meta.current_page} of {meta.last_page} · {meta.total} movements
          </span>
          <button className="btn" disabled={meta.current_page >= meta.last_page} onClick={() => setF({ ...f, page: meta.current_page + 1 })}>
            Next ›
          </button>
        </div>
      )}
    </section>
  )
}
