import { useState } from 'react'
import api, { errorText } from '../api'
import Icon from '../components/Icon.jsx'
import { useToast } from '../components/Toast.jsx'
import useFetch from '../useFetch'

const NEW_ITEM = { sku: '', quantity: 1 }

function ItemsEditor({ items, setItems, products }) {
  const update = (i, k, v) => setItems(items.map((it, idx) => (idx === i ? { ...it, [k]: v } : it)))
  return (
    <div className="items span">
      <span className="field-label">Items</span>
      {items.map((it, i) => (
        <div className="item-row" key={i}>
          <select value={it.sku} onChange={(e) => update(i, 'sku', e.target.value)} required>
            <option value="">Select a product…</option>
            {products.map((p) => (
              <option key={p.sku} value={p.sku}>
                {p.sku} – {p.name}
              </option>
            ))}
          </select>
          <input type="number" min="1" value={it.quantity} onChange={(e) => update(i, 'quantity', e.target.value)} aria-label="Quantity" required />
          <button
            type="button"
            className="icon-btn"
            onClick={() => setItems(items.filter((_, idx) => idx !== i))}
            disabled={items.length === 1}
            aria-label="Remove item"
          >
            <Icon name="close" size={16} />
          </button>
        </div>
      ))}
      <button type="button" className="link" onClick={() => setItems([...items, { ...NEW_ITEM }])}>
        + Add item
      </button>
    </div>
  )
}

export default function AdjustTransfer() {
  const notify = useToast()
  const products = useFetch('/products', { status: 'Active' }).data || []
  const warehouses = useFetch('/warehouses').data || []

  const [adj, setAdj] = useState({ warehouse_code: 'WH-001', direction: 'IN', remarks: '' })
  const [adjItems, setAdjItems] = useState([{ ...NEW_ITEM }])
  const [trf, setTrf] = useState({ from_warehouse_code: 'WH-001', to_warehouse_code: 'WH-002', remarks: '' })
  const [trfItems, setTrfItems] = useState([{ ...NEW_ITEM }])
  const [busy, setBusy] = useState('')

  const toItems = (items) => items.map((i) => ({ sku: i.sku, quantity: Number(i.quantity) }))

  async function submitAdj(e) {
    e.preventDefault()
    setBusy('adj')
    try {
      const { data } = await api.post('/adjustments', { ...adj, items: toItems(adjItems) })
      notify(`Adjustment posted as ${data.data.movement_number}.`)
      setAdjItems([{ ...NEW_ITEM }])
      setAdj({ ...adj, remarks: '' })
    } catch (err) {
      notify(errorText(err), 'error')
    } finally {
      setBusy('')
    }
  }

  async function submitTrf(e) {
    e.preventDefault()
    setBusy('trf')
    try {
      const { data } = await api.post('/transfers', { ...trf, items: toItems(trfItems) })
      notify(`Transfer ${data.data.transfer_number} posted (${data.data.out_movement_number} → ${data.data.in_movement_number}).`)
      setTrfItems([{ ...NEW_ITEM }])
      setTrf({ ...trf, remarks: '' })
    } catch (err) {
      notify(errorText(err), 'error')
    } finally {
      setBusy('')
    }
  }

  const whOptions = warehouses.map((w) => (
    <option key={w.warehouse_code} value={w.warehouse_code}>
      {w.warehouse_code} – {w.name}
    </option>
  ))

  return (
    <div className="grid-2">
      <form className="card form-grid" onSubmit={submitAdj}>
        <div className="card-head span">
          <h3>Stock adjustment</h3>
          <span className="muted">Corrections after a physical count, damage, etc.</span>
        </div>
        <label>
          Warehouse
          <select value={adj.warehouse_code} onChange={(e) => setAdj({ ...adj, warehouse_code: e.target.value })}>
            {whOptions}
          </select>
        </label>
        <label>
          Direction
          <select value={adj.direction} onChange={(e) => setAdj({ ...adj, direction: e.target.value })}>
            <option value="IN">Increase (ADJUSTMENT_IN)</option>
            <option value="OUT">Decrease (ADJUSTMENT_OUT)</option>
          </select>
        </label>
        <ItemsEditor items={adjItems} setItems={setAdjItems} products={products} />
        <label className="span">
          Remarks
          <input value={adj.remarks} onChange={(e) => setAdj({ ...adj, remarks: e.target.value })} placeholder="Reason for the adjustment" />
        </label>
        <div className="form-actions span">
          <button className="btn primary" disabled={busy === 'adj'}>
            {busy === 'adj' ? 'Posting…' : 'Post adjustment'}
          </button>
        </div>
      </form>

      <form className="card form-grid" onSubmit={submitTrf}>
        <div className="card-head span">
          <h3>Warehouse transfer</h3>
          <span className="muted">Moves stock out of one warehouse and into another.</span>
        </div>
        <label>
          From
          <select value={trf.from_warehouse_code} onChange={(e) => setTrf({ ...trf, from_warehouse_code: e.target.value })}>
            {whOptions}
          </select>
        </label>
        <label>
          To
          <select value={trf.to_warehouse_code} onChange={(e) => setTrf({ ...trf, to_warehouse_code: e.target.value })}>
            {whOptions}
          </select>
        </label>
        <ItemsEditor items={trfItems} setItems={setTrfItems} products={products} />
        <label className="span">
          Remarks
          <input value={trf.remarks} onChange={(e) => setTrf({ ...trf, remarks: e.target.value })} placeholder="Optional" />
        </label>
        <div className="form-actions span">
          <button className="btn primary" disabled={busy === 'trf'}>
            {busy === 'trf' ? 'Posting…' : 'Post transfer'}
          </button>
        </div>
      </form>
    </div>
  )
}
