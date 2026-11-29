import { useState } from 'react'
import Icon from '../components/Icon.jsx'
import useFetch from '../useFetch'
import { clean, fmt, num } from '../format'

export default function Stock() {
  const [filters, setFilters] = useState({ sku: '', warehouse_code: '', low_only: '' })
  const { data, error, loading, reload } = useFetch('/stock', clean(filters))
  const warehouses = useFetch('/warehouses').data || []

  const set = (k) => (e) =>
    setFilters({ ...filters, [k]: e.target.type === 'checkbox' ? (e.target.checked ? 1 : '') : e.target.value })

  return (
    <section className="card">
      <div className="toolbar">
        <input placeholder="Search SKU (e.g. SKU-0001)" value={filters.sku} onChange={set('sku')} />
        <select value={filters.warehouse_code} onChange={set('warehouse_code')}>
          <option value="">All warehouses</option>
          {warehouses.map((w) => (
            <option key={w.warehouse_code} value={w.warehouse_code}>
              {w.warehouse_code} – {w.name}
            </option>
          ))}
        </select>
        <label className="check">
          <input type="checkbox" checked={!!filters.low_only} onChange={set('low_only')} /> Low stock only
        </label>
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
              <th>SKU</th>
              <th>Product</th>
              <th>Warehouse</th>
              <th>Branch</th>
              <th className="num">On hand</th>
              <th className="num">Reorder level</th>
              <th>Last updated</th>
            </tr>
          </thead>
          <tbody>
            {loading && (
              <tr>
                <td colSpan="7" className="empty">
                  Loading…
                </td>
              </tr>
            )}
            {!loading &&
              data?.map((s) => (
                <tr key={s.sku + s.warehouse_code} className={s.is_low ? 'row-low' : ''}>
                  <td className="mono">{s.sku}</td>
                  <td>{s.name}</td>
                  <td>{s.warehouse_code}</td>
                  <td>{s.branch_code}</td>
                  <td className="num">
                    <b>{num(s.quantity)}</b> <span className="muted">{s.unit}</span>
                  </td>
                  <td className="num">{s.reorder_level}</td>
                  <td className="muted">{fmt(s.updated_at)}</td>
                </tr>
              ))}
            {!loading && data?.length === 0 && (
              <tr>
                <td colSpan="7" className="empty">
                  No stock records match the filters.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </section>
  )
}
