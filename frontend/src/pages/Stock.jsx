import { useState } from 'react'
import useFetch from '../useFetch'
import { clean, fmt } from '../format'

export default function Stock() {
  const [filters, setFilters] = useState({ sku: '', warehouse_code: '', branch_code: '', low_only: '' })
  const { data, error, loading, reload } = useFetch('/stock', clean(filters))
  const warehouses = useFetch('/warehouses').data || []

  const set = (k) => (e) => setFilters({ ...filters, [k]: e.target.type === 'checkbox' ? (e.target.checked ? 1 : '') : e.target.value })

  return (
    <>
      <header className="page-head">
        <h2>Stock (bawat SKU, bawat warehouse)</h2>
        <button className="secondary" onClick={reload}>
          Refresh
        </button>
      </header>
      <div className="filters">
        <input placeholder="SKU (hal. SKU-0001)" value={filters.sku} onChange={set('sku')} />
        <select value={filters.warehouse_code} onChange={set('warehouse_code')}>
          <option value="">Lahat ng warehouse</option>
          {warehouses.map((w) => (
            <option key={w.warehouse_code} value={w.warehouse_code}>
              {w.warehouse_code} – {w.name}
            </option>
          ))}
        </select>
        <label className="check">
          <input type="checkbox" checked={!!filters.low_only} onChange={set('low_only')} /> Low stock lang
        </label>
      </div>
      {error && <div className="alert error">{error}</div>}
      {loading ? (
        <p className="muted">Loading…</p>
      ) : (
        <table>
          <thead>
            <tr>
              <th>SKU</th>
              <th>Pangalan</th>
              <th>Warehouse</th>
              <th>Branch</th>
              <th className="num">Quantity</th>
              <th className="num">Reorder level</th>
              <th>Updated</th>
            </tr>
          </thead>
          <tbody>
            {data?.map((s) => (
              <tr key={s.sku + s.warehouse_code} className={s.is_low ? 'low' : ''}>
                <td>{s.sku}</td>
                <td>{s.name}</td>
                <td>{s.warehouse_code}</td>
                <td>{s.branch_code}</td>
                <td className="num">
                  <b>{s.quantity}</b> {s.unit}
                </td>
                <td className="num">{s.reorder_level}</td>
                <td>{fmt(s.updated_at)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </>
  )
}

