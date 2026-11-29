import { useState } from 'react'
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
    <>
      <header className="page-head">
        <h2>Movement history</h2>
      </header>
      <div className="filters">
        <select value={f.movement_type} onChange={set('movement_type')}>
          <option value="">Lahat ng type</option>
          {TYPES.map((t) => (
            <option key={t}>{t}</option>
          ))}
        </select>
        <select value={f.source_system} onChange={set('source_system')}>
          <option value="">Lahat ng source</option>
          <option>CRM</option>
          <option>PROC</option>
          <option>INV</option>
        </select>
        <input placeholder="Reference number" value={f.reference_number} onChange={set('reference_number')} />
        <input placeholder="SKU" value={f.sku} onChange={set('sku')} />
        <label className="inline">
          Mula <input type="date" value={f.date_from} onChange={set('date_from')} />
        </label>
        <label className="inline">
          Hanggang <input type="date" value={f.date_to} onChange={set('date_to')} />
        </label>
      </div>
      {error && <div className="alert error">{error}</div>}
      {loading ? (
        <p className="muted">Loading…</p>
      ) : (
        <>
          <table>
            <thead>
              <tr>
                <th>Movement #</th>
                <th>Petsa</th>
                <th>Type</th>
                <th>Source</th>
                <th>Reference</th>
                <th>Warehouse</th>
                <th>Items (bago → pagkatapos)</th>
                <th>By</th>
              </tr>
            </thead>
            <tbody>
              {data?.items.map((m) => (
                <tr key={m.movement_number}>
                  <td>{m.movement_number}</td>
                  <td>{fmt(m.created_at)}</td>
                  <td>
                    <span className={`badge ${m.movement_type.endsWith('_OUT') ? 'out' : 'in'}`}>{m.movement_type}</span>
                  </td>
                  <td>{m.source_system}</td>
                  <td>{m.reference_number}</td>
                  <td>{m.warehouse_code}</td>
                  <td>
                    {m.items.map((i) => (
                      <div key={i.sku}>
                        {i.sku} × {i.quantity} ({i.quantity_before} → {i.quantity_after})
                      </div>
                    ))}
                  </td>
                  <td>{m.performed_by || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {meta && (
            <div className="pager">
              <button className="secondary" disabled={meta.current_page <= 1} onClick={() => setF({ ...f, page: meta.current_page - 1 })}>
                ‹ Prev
              </button>
              <span>
                Page {meta.current_page} / {meta.last_page} · {meta.total} na movement
              </span>
              <button
                className="secondary"
                disabled={meta.current_page >= meta.last_page}
                onClick={() => setF({ ...f, page: meta.current_page + 1 })}
              >
                Next ›
              </button>
            </div>
          )}
        </>
      )}
    </>
  )
}
