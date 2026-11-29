import { NavLink, Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth.jsx'
import Login from './pages/Login.jsx'
import Products from './pages/Products.jsx'
import Warehouses from './pages/Warehouses.jsx'
import Stock from './pages/Stock.jsx'
import Movements from './pages/Movements.jsx'
import AdjustTransfer from './pages/AdjustTransfer.jsx'
import Alerts from './pages/Alerts.jsx'
import Integrations from './pages/Integrations.jsx'

function Layout({ children }) {
  const { user, logout, can } = useAuth()
  return (
    <div className="layout">
      <aside className="sidebar">
        <div className="brand">
          BuildSync <span>INV</span>
        </div>
        <nav>
          <NavLink to="/stock">Stock</NavLink>
          <NavLink to="/products">Products</NavLink>
          <NavLink to="/warehouses">Warehouses</NavLink>
          <NavLink to="/movements">Movement history</NavLink>
          <NavLink to="/adjust">Adjustment / Transfer</NavLink>
          <NavLink to="/alerts">Low-stock alerts</NavLink>
          {can('Admin') && <NavLink to="/settings/integrations">Settings · Integrations</NavLink>}
        </nav>
        <div className="user">
          <div>{user.name}</div>
          <small>
            {user.employee_no} · {user.role}
          </small>
          <button className="link" onClick={logout}>
            Logout
          </button>
        </div>
      </aside>
      <main className="content">{children}</main>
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
        <Route path="/stock" element={<Stock />} />
        <Route path="/products" element={<Products />} />
        <Route path="/warehouses" element={<Warehouses />} />
        <Route path="/movements" element={<Movements />} />
        <Route path="/adjust" element={<AdjustTransfer />} />
        <Route path="/alerts" element={<Alerts />} />
        {can('Admin') && <Route path="/settings/integrations" element={<Integrations />} />}
        <Route path="*" element={<Navigate to="/stock" replace />} />
      </Routes>
    </Layout>
  )
}
