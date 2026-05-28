import { useState } from 'react'
import { useAuth } from '../../app/AppProviders'
import { logoutApi } from '../../modules/pkg_Seguridad_Control_Institucional/CU02_CerrarSesion/services/logoutApi'
import Button from '../components/Button'
import Badge from '../components/Badge'
import Sidebar from './Sidebar'

export default function DashboardLayout({ title, currentPath, children }) {
  const { usuario, roles, cerrarSesionLocal } = useAuth()
  const [logoutLoading, setLogoutLoading] = useState(false)
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false)

  const roleNames = roles.map((role) => role.nombre)

  async function handleLogout() {
    try {
      setLogoutLoading(true)
      await logoutApi()
    } catch {
      // Si el token ya venció, igual limpiamos el lado cliente.
    } finally {
      cerrarSesionLocal()
      window.history.pushState({}, '', '/login')
      window.dispatchEvent(new Event('cup:navigate'))
      setLogoutLoading(false)
    }
  }

  return (
    <div className={`dashboard-shell ${sidebarCollapsed ? 'dashboard-shell--collapsed' : ''}`}>
      <Sidebar
        currentPath={currentPath}
        roles={roleNames}
        usuario={usuario}
        open={sidebarOpen}
        collapsed={sidebarCollapsed}
        onClose={() => setSidebarOpen(false)}
        onToggleCollapse={() => setSidebarCollapsed((current) => !current)}
        onLogout={logoutLoading ? undefined : handleLogout}
      />
      <main className="dashboard-main">
        <header className="topbar">
          <div className="topbar__group">
            <Button
              variant="ghost"
              size="sm"
              className="topbar__menu"
              onClick={() => setSidebarOpen(true)}
              title="Abrir menú"
            >
              ☰
            </Button>
            <div className="stack-xs">
              <p className="eyebrow">Panel académico</p>
              <h1 className="topbar__title">{title}</h1>
            </div>
          </div>
          <div className="topbar__group topbar__group--right">
            <div className="topbar__summary">
              <span className="topbar__summary-label">Sesión activa</span>
              <span className="topbar__summary-value">{usuario?.username || 'Usuario'}</span>
            </div>
            <div className="topbar__profile">
              <span className="topbar__profile-name">Rol principal</span>
              <Badge tone="amber">{roleNames[0] || 'Sin rol'}</Badge>
            </div>
          </div>
        </header>
        <section className="dashboard-content">
          <div className="page">{children}</div>
        </section>
      </main>
    </div>
  )
}
