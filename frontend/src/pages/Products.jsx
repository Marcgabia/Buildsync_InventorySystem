import { useState } from 'react'
import api, { errorText } from '../api'
import { useAuth } from '../auth.jsx'
import useFetch from '../useFetch'

const EMPTY = {
  sku: '',
  name: '',
  category: '',
  unit: '',
  price: '0.00',
  cost: '0.00',
  reorder_level: 0,
  reorder_quantity: 0,
  status: 'Active',
}

export default function Products() {
  const { can } = useAuth()
  const [q, setQ] = useState('')
  const { data, error, loading, reload } = useFetch('/products', q ? { q } : {})
  const [form, setForm] = useState(null) // null = sarado; {isNew, ...values}
  const [msg, setMsg] = useState('')
  const [formError, setFormError] = useState('')

  const edit = can('Admin', 'Manager')

  async function save(e) {
    e.preventDefault()
    setFormError('')
    try {
      const { isNew, ...body } = form
      if (isNew) await api.post('/products', body)
      else await api.put(`/products/${form.sku}`, body)
      setMsg(`Na-save ang ${form.sku}.`)
      setForm(null)
      reload()
    } catch (err) {
      setFormError(errorText(err))
    }
  }

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  return (
    <>
      <header className="page-head">
        <h2>Products</h2>
        {edit && (
          <button onClick={() => setForm({ ...EMPTY, isNew: true })}>+ Bagong product</button>
        )}
      </header>
      <div className="filters">
        <input placeholder="Hanapin ang SKU o pangalan" value={q} onChange={(e) => setQ(e.target.value)} />
      </div>
      {msg && <div className="alert ok">{msg}</div>}
      {error && <div className="alert error">{error}</div>}

      {form && (
        <form className="card form-grid" onSubmit={save}>
          <h3>{form.isNew ? 'Bagong product' : `I-edit ang ${form.sku}`}</h3>
          <label>
            SKU
            <input value={form.sku} onChange={set('sku')} disabled={!form.isNew} placeholder="SKU-0050" required />
          </label>
          <label>
            Pangalan
            <input value={form.name} onChange={set('name')} required />
          </label>
          <label>
            Category
            <input value={form.category || ''} onChange={set('category')} />
          </label>
          <label>
            Unit
            <input value={form.unit || ''} onChange={set('unit')} />
          </label>
          <label>
            Price
            <input type="number" step="0.01" min="0" value={form.price} onChange={set('price')} required />
          </label>
          <label>
            Cost
            <input type="number" step="0.01" min="0" value={form.cost} onChange={set('cost')} required />
          </label>
          <label>
            Reorder level
            <input type="number" min="0" value={form.reorder_level} onChange={set('reorder_level')} required />
          </label>
          <label>
            Reorder quantity
            <input type="number" min="0" value={form.reorder_quantity} onChange={set('reorder_quantity')} required />
          </label>
          <label>
            Status
            <select value={form.status} onChange={set('status')}>
              <option>Active</option>
              <option>Inactive</option>
            </select>
          </label>
          <p className="muted span">
            Ang preferred supplier ay galing sa kopya ng supplier products (PROC). Ang stock ay binabago lang sa
            Adjustment / Transfer.
          </p>
          {formError && <div className="alert error span">{formError}</div>}
          <div className="actions span">
            <button>Save</button>
            <button type="button" className="secondary" onClick={() => setForm(null)}>
              Cancel
            </button>
          </div>
        </form>
      )}

      {loading ? (
        <p className="muted">Loading…</p>
      ) : (
        <table>
          <thead>
            <tr>
              <th>SKU</th>
              <th>Pangalan</th>
              <th>Category</th>
              <th className="num">Price</th>
              <th className="num">Cost</th>
              <th className="num">Reorder lvl</th>
              <th className="num">Reorder qty</th>
              <th>Pref. supplier</th>
              <th className="num">Total stock</th>
              <th>Status</th>
              {edit && <th></th>}
            </tr>
          </thead>
          <tbody>
            {data?.map((p) => (
              <tr key={p.sku}>
                <td>{p.sku}</td>
                <td>{p.name}</td>
                <td>{p.category}</td>
                <td className="num">{p.price}</td>
                <td className="num">{p.cost}</td>
                <td className="num">{p.reorder_level}</td>
                <td className="num">{p.reorder_quantity}</td>
                <td>{p.preferred_supplier_code || '—'}</td>
                <td className="num">{p.total_stock}</td>
                <td>
                  <span className={`badge ${p.status}`}>{p.status}</span>
                </td>
                {edit && (
                  <td>
                    <button className="link" onClick={() => setForm({ ...p, isNew: false })}>
                      Edit
                    </button>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </>
  )
}
