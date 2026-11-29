import { Link } from 'react-router-dom'
import Badge from '../components/Badge.jsx'
import useFetch from '../useFetch'
import { fmt, num } from '../format'

function Kpi({ label, value, hint, tone = '' }) {
  return (
    <div className={`kpi ${tone}`}>
      <span>{label}</span>
      <strong>{value}</strong>
      {hint && <small>{hint}</small>}
    </div>
  )
}

export default function Dashboard() {
  const products = useFetch('/products')
  const warehouses = useFetch('/warehouses')
  const low = useFetch('/stock', { low_only: 1 })
  const alerts = useFetch('/alerts', { status: 'Open' })
  const recent = useFetch('/movements', { per_page: 8 })

  const totalUnits = (products.data || []).reduce((sum, p) => sum + (p.total_stock || 0), 0)
  const activeProducts = (products.data || []).filter((p) => p.status === 'Active').length

  return (
    <>
      <div className="kpis">
        <Kpi label="Active products" value={products.loading ? '…' : num(activeProducts)} hint={`${num(products.data?.length)} total`} />
        <Kpi label="Units on hand" value={products.loading ? '…' : num(totalUnits)} hint={`across ${num(warehouses.data?.length)} warehouses`} />
        <Kpi label="Low-stock items" value={low.loading ? '…' : num(low.data?.length)} hint="at or below reorder level" tone={low.data?.length ? 'warn' : ''} />
        <Kpi label="Open alerts" value={alerts.loading ? '…' : num(alerts.data?.length)} hint="purchase requests to PROC" tone={alerts.data?.length ? 'danger' : ''} />
      </div>

      <div className="grid-2">
        <section className="card">
          <div className="card-head">
            <h3>Recent movements</h3>
            <Link to="/movements" className="link">
              View all
            </Link>
          </div>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Movement</th>
                  <th>Type</th>
                  <th>Warehouse</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                {recent.data?.items.map((m) => (
                  <tr key={m.movement_number}>
                    <td className="mono">{m.movement_number}</td>
                    <td>
                      <Badge value={m.movement_type} tone={m.movement_type.endsWith('_OUT') ? 'red' : 'green'} />
                    </td>
                    <td>{m.warehouse_code}</td>
                    <td className="muted">{fmt(m.created_at)}</td>
                  </tr>
                ))}
                {recent.data?.items.length === 0 && (
                  <tr>
                    <td colSpan="4" className="empty">
                      No movements yet.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>

        <section className="card">
          <div className="card-head">
            <h3>Low stock</h3>
            <Link to="/stock" className="link">
              Stock levels
            </Link>
          </div>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>SKU</th>
                  <th>Product</th>
                  <th>Warehouse</th>
                  <th className="num">Qty / Reorder</th>
                </tr>
              </thead>
              <tbody>
                {low.data?.slice(0, 8).map((s) => (
                  <tr key={s.sku + s.warehouse_code}>
                    <td className="mono">{s.sku}</td>
                    <td>{s.name}</td>
                    <td>{s.warehouse_code}</td>
                    <td className="num">
                      <b className="text-danger">{s.quantity}</b> / {s.reorder_level}
                    </td>
                  </tr>
                ))}
                {low.data?.length === 0 && (
                  <tr>
                    <td colSpan="4" className="empty">
                      All items are above their reorder level.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </>
  )
}
