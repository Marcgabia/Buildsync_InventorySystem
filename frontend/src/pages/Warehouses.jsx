import { useState } from 'react'
import api, { errorText } from '../api'
import { useAuth } from '../auth.jsx'
import Badge from '../components/Badge.jsx'
import Icon from '../components/Icon.jsx'
import Modal from '../components/Modal.jsx'
import { useToast } from '../components/Toast.jsx'
import useFetch from '../useFetch'

export default function Warehouses() {
  const { can } = useAuth()
  const notify = useToast()
  const { data, error, loading, reload } = useFetch('/warehouses')
  const branches = useFetch('/lookups').data?.branches || []
  const [form, setForm] = useState(null)
  const [formError, setFormError] = useState('')
  const [saving, setSaving] = useState(false)
  const editable = can('Admin', 'Manager')

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })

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
      if (isNew) await api.post('/warehouses', body)
      else await api.put(`/warehouses/${form.warehouse_code}`, body)
      notify(`${form.warehouse_code} saved.`)
      setForm(null)
      reload()
    } catch (err) {
      setFormError(errorText(err))
    } finally {
      setSaving(false)
    }
  }

  const branchName = (code) => branches.find((b) => b.branch_code === code)?.name

  return (
    <section className="card">
      <div className="toolbar">
        <span className="muted">One default warehouse per branch receives stock when no warehouse is specified.</span>
        <span className="spacer" />
        {editable && (
          <button
            className="btn primary"
            onClick={() =>
              open({
                isNew: true,
                warehouse_code: '',
                name: '',
                branch_code: branches[0]?.branch_code || '',
                is_default: false,
                status: 'Active',
              })
            }
          >
            <Icon name="plus" size={16} /> New warehouse
          </button>
        )}
      </div>

      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Code</th>
              <th>Name</th>
              <th>Branch</th>
              <th>Default</th>
              <th>Status</th>
              {editable && <th />}
            </tr>
          </thead>
          <tbody>
            {loading && (
              <tr>
                <td colSpan="6" className="empty">
                  Loading…
                </td>
              </tr>
            )}
            {!loading &&
              data?.map((w) => (
                <tr key={w.warehouse_code}>
                  <td className="mono">{w.warehouse_code}</td>
                  <td>{w.name}</td>
                  <td>
                    {w.branch_code} <span className="muted">{branchName(w.branch_code)}</span>
                  </td>
                  <td>{w.is_default ? <Badge value="Default" tone="blue" /> : <span className="muted">—</span>}</td>
                  <td>
                    <Badge value={w.status} />
                  </td>
                  {editable && (
                    <td className="actions-cell">
                      <button className="link" onClick={() => open({ ...w, isNew: false })}>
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
        <Modal title={form.isNew ? 'New warehouse' : `Edit ${form.warehouse_code}`} onClose={() => setForm(null)} width={560}>
          <form className="form-grid" onSubmit={save}>
            <label>
              Warehouse code
              <input value={form.warehouse_code} onChange={set('warehouse_code')} disabled={!form.isNew} placeholder="WH-004" required />
            </label>
            <label>
              Name
              <input value={form.name} onChange={set('name')} required />
            </label>
            <label>
              Branch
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
              <input type="checkbox" checked={form.is_default} onChange={set('is_default')} /> Default warehouse for this branch
            </label>
            {formError && <div className="alert error span">{formError}</div>}
            <div className="form-actions span">
              <button type="button" className="btn" onClick={() => setForm(null)}>
                Cancel
              </button>
              <button className="btn primary" disabled={saving}>
                {saving ? 'Saving…' : 'Save warehouse'}
              </button>
            </div>
          </form>
        </Modal>
      )}
    </section>
  )
}
