import { useState } from 'react'
import { NavLink, Navigate, Route, Routes, useLocation } from 'react-router-dom'
import { useAuth } from './auth.jsx'
import Icon from './components/Icon.jsx'
import Login from './pages/Login.jsx'
import Dashboard from './pages/Dashboard.jsx'
import Products from './pages/Products.jsx'
import Warehouses from './pages/Warehouses.jsx'
import Stock from './pages/Stock.jsx'
import Movements from './pages/Movements.jsx'
import AdjustTransfer from './pages/AdjustTransfer.jsx'
import Alerts from './pages/Alerts.jsx'
import Integrations from './pages/Integrations.jsx'

const NAV = [
  { section: 'Overview', items: [{ to: '/dashboard', label: 'Dashboard', icon: 'dashboard' }] },
  {
    section: 'Inventory',
    items: [
      { to: '/stock', label: 'Stock levels', icon: 'stock' },
      { to: '/products', label: 'Products', icon: 'products' },
      { to: '/warehouses', label: 'Warehouses', icon: 'warehouse' },
    ],
  },
  {
    section: 'Operations',
    items: [
      { to: '/movements', label: 'Movement history', icon: 'history' },
      { to: '/adjust', label: 'Adjust & transfer', icon: 'adjust' },
      { to: '/alerts', label: 'Low-stock alerts', icon: 'alert' },
    ],
  },
  { section: 'Settings', admin: true, items: [{ to: '/settings/integrations', label: 'Integrations', icon: 'settings' }] },
]

const TITLES = Object.fromEntries(NAV.flatMap((s) => s.items.map((i) => [i.to, i.label])))

function Layout({ children }) {
  const { user, logout, can } = useAuth()
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)
  const initials = user.name
    .split(' ')
    .map((p) => p[0])
    .slice(0, 2)
    .join('')

  return (
    <div className={`shell ${open ? 'nav-open' : ''}`}>
      <aside className="sidebar">
        <div className="brand">
          <span className="logo">BS</span>
          <div>
            <strong>BuildSync</strong>
            <small>Inventory</small>
          </div>
        </div>
        <nav onClick={() => setOpen(false)}>
          {NAV.filter((s) => !s.admin || can('Admin')).map((s) => (
            <div key={s.section} className="nav-section">
              <span className="nav-label">{s.section}</span>
              {s.items.map((i) => (
                <NavLink key={i.to} to={i.to}>
                  <Icon name={i.icon} />
                  {i.label}
                </NavLink>
              ))}
            </div>
          ))}
        </nav>
      </aside>
      <div className="backdrop" onClick={() => setOpen(false)} />

      <div className="main">
        <header className="topbar">
          <button className="icon-btn menu-btn" onClick={() => setOpen(true)} aria-label="Open menu">
            <Icon name="menu" />
          </button>
          <h1>{TITLES[pathname] || 'BuildSync Inventory'}</h1>
          <div className="user-chip">
            <span className="avatar">{initials}</span>
            <div className="user-meta">
              <strong>{user.name}</strong>
              <small>
                {user.role} · {user.employee_no}
              </small>
            </div>
            <button className="icon-btn" onClick={logout} title="Sign out" aria-label="Sign out">
              <Icon name="logout" />
            </button>
          </div>
        </header>
        <main className="content">{children}</main>
      </div>
    </div>
  )
}

export default function App() {
  const { user, can } = useAuth()

  if (!user) {
    return (
      <Routes>
        <Route path="*" element={<Login />} />
      </Routes>
    )
  }

  return (
    <Layout>
      <Routes>
        <Route path="/dashboard" element={<Dashboard />} />
        <Route path="/stock" element={<Stock />} />
        <Route path="/products" element={<Products />} />
        <Route path="/warehouses" element={<Warehouses />} />
        <Route path="/movements" element={<Movements />} />
        <Route path="/adjust" element={<AdjustTransfer />} />
        <Route path="/alerts" element={<Alerts />} />
        {can('Admin') && <Route path="/settings/integrations" element={<Integrations />} />}
        <Route path="*" element={<Navigate to="/dashboard" replace />} />
      </Routes>
    </Layout>
  )
}
