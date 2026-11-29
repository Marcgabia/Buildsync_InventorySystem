import { useState } from 'react'
import api, { errorText } from '../api'
import { useAuth } from '../auth.jsx'
import Badge from '../components/Badge.jsx'
import Icon from '../components/Icon.jsx'
import Modal from '../components/Modal.jsx'
import { useToast } from '../components/Toast.jsx'
import useFetch from '../useFetch'
import { num } from '../format'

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
  const notify = useToast()
  const [q, setQ] = useState('')
  const { data, error, loading, reload } = useFetch('/products', q ? { q } : {})
  const [form, setForm] = useState(null) // null = closed; otherwise { isNew, ...values }
  const [formError, setFormError] = useState('')
  const [saving, setSaving] = useState(false)

  const editable = can('Admin', 'Manager')
  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  function open(values) {
    setFormError('')
    setForm(values)
  }

  async function save(e) {
    e.preventDefault()
    setSaving(true)
    setFormError('')
    try {
      const { isNew, ...body } = form
      if (isNew) await api.post('/products', body)
      else await api.put(`/products/${form.sku}`, body)
      notify(`${form.sku} saved.`)
      setForm(null)
      reload()
    } catch (err) {
      setFormError(errorText(err))
    } finally {
      setSaving(false)
    }
  }

  return (
    <section className="card">
      <div className="toolbar">
        <input placeholder="Search by SKU or name" value={q} onChange={(e) => setQ(e.target.value)} />
        <span className="spacer" />
        {editable && (
          <button className="btn primary" onClick={() => open({ ...EMPTY, isNew: true })}>
            <Icon name="plus" size={16} /> New product
          </button>
        )}
      </div>

      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>SKU</th>
              <th>Name</th>
              <th>Category</th>
              <th className="num">Price</th>
              <th className="num">Cost</th>
              <th className="num">Reorder level</th>
              <th className="num">Reorder qty</th>
              <th>Preferred supplier</th>
              <th className="num">Total stock</th>
              <th>Status</th>
              {editable && <th />}
            </tr>
          </thead>
          <tbody>
            {loading && (
              <tr>
                <td colSpan="11" className="empty">
                  Loading…
                </td>
              </tr>
            )}
            {!loading &&
              data?.map((p) => (
                <tr key={p.sku}>
                  <td className="mono">{p.sku}</td>
                  <td>{p.name}</td>
                  <td>{p.category}</td>
                  <td className="num">{p.price}</td>
                  <td className="num">{p.cost}</td>
                  <td className="num">{p.reorder_level}</td>
                  <td className="num">{p.reorder_quantity}</td>
                  <td>{p.preferred_supplier_code || <span className="muted">—</span>}</td>
                  <td className="num">{num(p.total_stock)}</td>
                  <td>
                    <Badge value={p.status} />
                  </td>
                  {editable && (
                    <td className="actions-cell">
                      <button className="link" onClick={() => open({ ...p, isNew: false })}>
                        Edit
                      </button>
                    </td>
                  )}
                </tr>
              ))}
          </tbody>
        </table>
      </div>

      {form && (
        <Modal title={form.isNew ? 'New product' : `Edit ${form.sku}`} onClose={() => setForm(null)}>
          <form className="form-grid" onSubmit={save}>
            <label>
              SKU
              <input value={form.sku} onChange={set('sku')} disabled={!form.isNew} placeholder="SKU-0050" required />
            </label>
            <label>
              Name
              <input value={form.name} onChange={set('name')} required />
            </label>
            <label>
              Category
              <input value={form.category || ''} onChange={set('category')} />
            </label>
            <label>
              Unit
              <input value={form.unit || ''} onChange={set('unit')} placeholder="pc, box, bag…" />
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
            <p className="hint span">
              The preferred supplier is synced from Procurement. Stock quantities change only through stock movements
              (Adjust &amp; transfer).
            </p>
            {formError && <div className="alert error span">{formError}</div>}
            <div className="form-actions span">
              <button type="button" className="btn" onClick={() => setForm(null)}>
                Cancel
              </button>
              <button className="btn primary" disabled={saving}>
                {saving ? 'Saving…' : 'Save product'}
              </button>
            </div>
          </form>
        </Modal>
      )}
    </section>
  )
}
