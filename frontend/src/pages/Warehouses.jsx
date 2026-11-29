import { useState } from 'react'
import api, { errorText } from '../api'
import { useAuth } from '../auth.jsx'
import useFetch from '../useFetch'

export default function Warehouses() {
  const { can } = useAuth()
  const { data, error, loading, reload } = useFetch('/warehouses')
  const branches = useFetch('/lookups').data?.branches || []
  const [form, setForm] = useState(null)
  const [formError, setFormError] = useState('')
  const edit = can('Admin', 'Manager')

  async function save(e) {
    e.preventDefault()
    setFormError('')
    try {
      const { isNew, ...body } = form
      if (isNew) await api.post('/warehouses', body)
      else await api.put(`/warehouses/${form.warehouse_code}`, body)
      setForm(null)
      reload()
    } catch (err) {
      setFormError(errorText(err))
    }
  }

  const set = (k) => (e) =>
    setForm({ ...form, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })

  return (
    <>
      <header className="page-head">
        <h2>Warehouses</h2>
        {edit && (
          <button
            onClick={() =>
              setForm({ isNew: true, warehouse_code: '', name: '', branch_code: branches[0]?.branch_code || '', is_default: false, status: 'Active' })
            }
          >
            + Bagong warehouse
          </button>
        )}
      </header>
      {error && <div className="alert error">{error}</div>}

      {form && (
        <form className="card form-grid" onSubmit={save}>
          <h3>{form.isNew ? 'Bagong warehouse' : `I-edit ang ${form.warehouse_code}`}</h3>
          <label>
            Warehouse code
            <input value={form.warehouse_code} onChange={set('warehouse_code')} disabled={!form.isNew} placeholder="WH-004" required />
          </label>
          <label>
            Pangalan
            <input value={form.name} onChange={set('name')} required />
          </label>
          <label>
            Branch (galing HR)
            <select value={form.branch_code} onChange={set('branch_code')}>
              {branches.map((b) => (
                <option key={b.branch_code} value={b.branch_code}>
                  {b.branch_code} – {b.name}
                </option>
              ))}
            </select>
          </label>
          <label>
            Status
            <select value={form.status} onChange={set('status')}>
              <option>Active</option>
              <option>Inactive</option>
            </select>
          </label>
          <label className="check span">
            <input type="checkbox" checked={form.is_default} onChange={set('is_default')} /> Default warehouse ng branch
            (isa lang bawat branch)
          </label>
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
              <th>Code</th>
              <th>Pangalan</th>
              <th>Branch</th>
              <th>Default</th>
              <th>Status</th>
              {edit && <th></th>}
            </tr>
          </thead>
          <tbody>
            {data?.map((w) => (
              <tr key={w.warehouse_code}>
                <td>{w.warehouse_code}</td>
                <td>{w.name}</td>
                <td>{w.branch_code}</td>
                <td>{w.is_default ? '✔' : ''}</td>
                <td>
                  <span className={`badge ${w.status}`}>{w.status}</span>
                </td>
                {edit && (
                  <td>
                    <button className="link" onClick={() => setForm({ ...w, isNew: false })}>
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
