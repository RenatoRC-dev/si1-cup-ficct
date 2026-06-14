import { useMemo, useState } from 'react'
import { navigate } from '../../app/router'
import Badge from '../components/Badge'
import Button from '../components/Button'

const PACKAGE_MENU = [
  {
    id: 'seguridad',
    title: 'Gestion Seguridad y Control Institucional',
    short: 'SEG',
    items: [
      { label: 'Usuarios y roles', short: 'UR', path: '/usuarios', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Bitacora', short: 'BI', path: '/bitacora', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
    ],
  },
  {
    id: 'configuracion',
    title: 'Gestion Configuracion Academica CUP',
    short: 'CFG',
    items: [
      { label: 'Gestiones CUP', short: 'GC', path: '/gestiones', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Carreras y cupos', short: 'CC', path: '/carreras-cupos', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Materias CUP', short: 'MC', path: '/materias', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Localidades y clasificacion', short: 'LC', path: '/localidades', roles: ['ADMINISTRADOR_ACADEMICO'] },
    ],
  },
  {
    id: 'operacion',
    title: 'Gestion Operacion y Planificacion CUP',
    short: 'OPE',
    items: [
      { label: 'Docentes', short: 'DO', path: '/docentes', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Aulas, horarios y turnos', short: 'AT', path: '/aulas-horarios', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Inscripcion, requisitos y pago', short: 'IP', path: '/postulantes', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Grupos CUP', short: 'GR', path: '/grupos', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Asignaciones academicas', short: 'AA', path: '/asignaciones', roles: ['ADMINISTRADOR_ACADEMICO', 'DOCENTE'] },
    ],
  },
  {
    id: 'evaluacion',
    title: 'Gestion Evaluacion, Admision y Resultados',
    short: 'EVA',
    items: [
      { label: 'Evaluaciones y notas', short: 'EN', path: '/evaluaciones-notas', roles: ['ADMINISTRADOR_ACADEMICO', 'DOCENTE'] },
      { label: 'Aprobacion CUP', short: 'AC', path: '/aprobacion-cup', roles: ['ADMINISTRADOR_ACADEMICO'] },
      { label: 'Admision por cupos', short: 'AD', path: '/admision-cupos', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
      { label: 'Publicacion de resultados', short: 'PR', path: '/publicacion-resultados', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
      { label: 'Consulta de postulante', short: 'CP', path: '/consulta-estado', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
    ],
  },
  {
    id: 'reportes',
    title: 'Gestion Reportes e Historial Academico',
    short: 'REP',
    items: [
      { label: 'Reportes', short: 'RE', path: '/reportes', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
      { label: 'Reportes por voz', short: 'RV', path: '/reportes-voz', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
      { label: 'Historial CUP', short: 'HC', path: '/historial-cup', roles: ['ADMINISTRADOR_ACADEMICO', 'AUTORIDAD_ACADEMICA'] },
    ],
  },
]

export default function Sidebar({
  currentPath,
  roles,
  usuario,
  onLogout,
  open,
  onClose,
  collapsed,
  onToggleCollapse,
}) {
  const [expanded, setExpanded] = useState({
    seguridad: true,
    configuracion: true,
    operacion: true,
    evaluacion: false,
    reportes: false,
  })

  const visiblePackages = useMemo(() => {
    return PACKAGE_MENU.map((group) => ({
      ...group,
      items: group.items.filter((item) => !item.roles || item.roles.some((role) => roles.includes(role))),
    })).filter((group) => group.items.length > 0)
  }, [roles])

  function togglePackage(id) {
    if (collapsed) {
      return
    }

    setExpanded((current) => ({
      ...current,
      [id]: !current[id],
    }))
  }

  function renderLink(path, label, shortLabel) {
    const active = currentPath === path

    return (
      <button
        type="button"
        className={`sidebar__link ${active ? 'sidebar__link--active' : ''}`}
        title={label}
        onClick={() => {
          navigate(path)
          onClose?.()
        }}
      >
        <span className="sidebar__link-text">{collapsed ? shortLabel || label : label}</span>
      </button>
    )
  }

  return (
    <>
      <div className={`sidebar-backdrop ${open ? 'sidebar-backdrop--visible' : ''}`} onClick={onClose} />
      <aside className={`sidebar ${open ? 'sidebar--open' : ''} ${collapsed ? 'sidebar--collapsed' : ''}`}>
        <div className="sidebar__brand">
          <div className="sidebar__brand-copy">
            <p className="eyebrow eyebrow--light">FICCT</p>
            <strong>CUP FICCT</strong>
          </div>
          <button
            type="button"
            className="sidebar__toggle"
            onClick={onToggleCollapse}
            title={collapsed ? 'Expandir menu' : 'Contraer menu'}
          >
            {collapsed ? '>>' : '<<'}
          </button>
          <button
            type="button"
            className="sidebar__close"
            onClick={onClose}
            title="Cerrar menu"
          >
            X
          </button>
        </div>

        <div className="sidebar__user">
          <div className="sidebar__avatar" title={usuario?.username || 'Usuario'}>
            {(usuario?.username || 'U').slice(0, 1).toUpperCase()}
          </div>
          <div className="stack-xs sidebar__user-copy">
            <strong>{usuario?.username || 'Usuario'}</strong>
            <div className="sidebar__badges">
              {roles.length === 0 ? <Badge tone="neutral">Sin rol</Badge> : null}
              {roles.map((role) => (
                <Badge key={role} tone="info">
                  {collapsed ? role.slice(0, 3) : role}
                </Badge>
              ))}
            </div>
            <button
              type="button"
              className="sidebar__profile-link"
              onClick={() => {
                navigate('/perfil')
                onClose?.()
              }}
              title="Ver perfil"
            >
              {collapsed ? 'Perfil' : 'Ver perfil'}
            </button>
          </div>
        </div>

        <nav className="sidebar__nav">
          <div className="sidebar__section">
            {renderLink('/dashboard', 'Panel principal', 'PP')}
          </div>

          {visiblePackages.map((group) => (
            <section key={group.id} className="sidebar__section">
              <button
                type="button"
                className="sidebar__package"
                onClick={() => togglePackage(group.id)}
                title={group.title}
              >
                <span className="sidebar__package-text">{collapsed ? group.short : group.title}</span>
                {!collapsed ? (
                  <span className="sidebar__package-meta">
                    <span className="sidebar__package-mark">{expanded[group.id] ? '-' : '+'}</span>
                  </span>
                ) : null}
              </button>

              {!collapsed && expanded[group.id] && (
                <div className="sidebar__items">
                  {group.items.map((item) => (
                    item.pending ? (
                      <div key={item.label} className="sidebar__item sidebar__item--disabled" title={item.label}>
                        <span>{item.label}</span>
                        <Badge tone="neutral">Pendiente</Badge>
                      </div>
                    ) : (
                      <div key={item.path} className="sidebar__item">
                        {renderLink(item.path, item.label, item.short)}
                      </div>
                    )
                  ))}
                </div>
              )}

              {collapsed && ['seguridad', 'configuracion', 'operacion', 'evaluacion', 'reportes'].includes(group.id) && (
                <div className="sidebar__items sidebar__items--collapsed">
                  {group.items
                    .filter((item) => !item.pending)
                    .map((item) => (
                      <div key={item.path} className="sidebar__item">
                        {renderLink(item.path, item.label, item.short)}
                      </div>
                    ))}
                </div>
              )}
            </section>
          ))}
        </nav>

        <div className="sidebar__footer">
          <Button
            variant="secondary"
            onClick={onLogout}
            className="sidebar__logout"
            title="Cerrar sesion"
          >
            {collapsed ? 'Salir' : 'Cerrar sesion'}
          </Button>
        </div>
      </aside>
    </>
  )
}
