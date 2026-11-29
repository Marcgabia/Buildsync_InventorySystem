import { useState } from 'react'
import api, { errorText } from '../api'
import useFetch from '../useFetch'

function ItemsEditor({ items, setItems, products }) {
  const update = (i, k, v) => setItems(items.map((it, idx) => (idx === i ? { ...it, [k]: v } : it)))
  return (
    <div className="items span">
      {items.map((it, i) => (
        <div className="item-row" key={i}>
          <select value={it.sku} onChange={(e) => update(i, 'sku', e.target.value)} required>
            <option value="">— SKU —</option>
            {products.map((p) => (
              <option key={p.sku} value={p.sku}>
                {p.sku} – {p.name}
              </option>
            ))}
          </select>
          <input type="number" min="1" value={it.quantity} onChange={(e) => update(i, 'quantity', e.target.value)} required />
          {items.length > 1 && (
            <button type="button" className="link" onClick={() => setItems(items.filter((_, idx) => idx !== i))}>
              Alisin
            </button>
          )}
        </div>
      ))}
      <button type="button" className="secondary" onClick={() => setItems([...items, { sku: '', quantity: 1 }])}>
        + Item
      </button>
    </div>
  )
}

export default function AdjustTransfer() {
  const products = useFetch('/products').data || []
  const warehouses = useFetch('/warehouses').data || []

  const [adj, setAdj] = useState({ warehouse_code: 'WH-001', direction: 'IN', remarks: '' })
  const [adjItems, setAdjItems] = useState([{ sku: '', quantity: 1 }])
  const [trf, setTrf] = useState({ from_warehouse_code: 'WH-001', to_warehouse_code: 'WH-002', remarks: '' })
  const [trfItems, setTrfItems] = useState([{ sku: '', quantity: 1 }])
  const [msg, setMsg] = useState({ type: '', text: '' })

  const toItems = (items) => items.map((i) => ({ sku: i.sku, quantity: Number(i.quantity) }))

  async function submitAdj(e) {
    e.preventDefault()
    try {
      const { data } = await api.post('/adjustments', { ...adj, items: toItems(adjItems) })
      setMsg({ type: 'ok', text: `Adjustment posted: ${data.data.movement_number}` })
      setAdjItems([{ sku: '', quantity: 1 }])
    } catch (err) {
      setMsg({ type: 'error', text: errorText(err) })
    }
  }

  async function submitTrf(e) {
    e.preventDefault()
    try {
      const { data } = await api.post('/transfers', { ...trf, items: toItems(trfItems) })
      setMsg({
        type: 'ok',
        text: `Transfer ${data.data.transfer_number}: ${data.data.out_movement_number} (OUT) at ${data.data.in_movement_number} (IN)`,
      })
      setTrfItems([{ sku: '', quantity: 1 }])
    } catch (err) {
      setMsg({ type: 'error', text: errorText(err) })
    }
  }

  const whOptions = warehouses.map((w) => (
    <option key={w.warehouse_code} value={w.warehouse_code}>
      {w.warehouse_code} – {w.name}
    </option>
  ))

  return (
    <>
      <header className="page-head">
        <h2>Adjustment at Transfer</h2>
      </header>
      <p className="muted">Lahat ng pagbabago ng stock ay dumadaan sa StockMovementService, kaya laging may record sa Movement history.</p>
      {msg.text && <div className={`alert ${msg.type}`}>{msg.text}</div>}

      <div className="two-col">
        <form className="card form-grid" onSubmit={submitAdj}>
          <h3>Adjustment</h3>
          <label>
            Warehouse
            <select value={adj.warehouse_code} onChange={(e) => setAdj({ ...adj, warehouse_code: e.target.value })}>
              {whOptions}
            </select>
          </label>
          <label>
            Uri
            <select value={adj.direction} onChange={(e) => setAdj({ ...adj, direction: e.target.value })}>
              <option value="IN">ADJUSTMENT_IN (dagdag)</option>
              <option value="OUT">ADJUSTMENT_OUT (bawas)</option>
            </select>
          </label>
          <ItemsEditor items={adjItems} setItems={setAdjItems} products={products} />
          <label className="span">
            Remarks
            <input value={adj.remarks} onChange={(e) => setAdj({ ...adj, remarks: e.target.value })} placeholder="hal. Physical count" />
          </label>
          <div className="actions span">
            <button>Post adjustment</button>
          </div>
        </form>

        <form className="card form-grid" onSubmit={submitTrf}>
          <h3>Transfer</h3>
          <label>
            Mula sa
            <select value={trf.from_warehouse_code} onChange={(e) => setTrf({ ...trf, from_warehouse_code: e.target.value })}>
              {whOptions}
            </select>
          </label>
          <label>
            Papunta sa
            <select value={trf.to_warehouse_code} onChange={(e) => setTrf({ ...trf, to_warehouse_code: e.target.value })}>
              {whOptions}
            </select>
          </label>
          <ItemsEditor items={trfItems} setItems={setTrfItems} products={products} />
          <label className="span">
            Remarks
            <input value={trf.remarks} onChange={(e) => setTrf({ ...trf, remarks: e.target.value })} />
          </label>
          <div className="actions span">
            <button>Post transfer</button>
          </div>
        </form>
      </div>
    </>
  )
}
