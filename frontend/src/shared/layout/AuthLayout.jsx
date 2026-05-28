export default function AuthLayout({ children }) {
  return (
    <main className="auth-shell">
      <section className="auth-panel">
        <div className="auth-panel__hero">
          <p className="eyebrow eyebrow--light">Universidad Autonoma Gabriel Rene Moreno</p>
          <h1 className="auth-panel__title">CUP FICCT</h1>
          <p className="auth-panel__subtitle">
            Sistema de gestion academica para el Curso Preuniversitario.
          </p>
          <div className="auth-tags">
            <span className="auth-tag">Administradores</span>
            <span className="auth-tag">Docentes</span>
            <span className="auth-tag">Autoridades academicas</span>
          </div>
          <p className="auth-panel__note">
            Acceso exclusivo para usuarios internos. El historial de acciones relevantes queda
            registrado para control institucional.
          </p>
        </div>
        <section className="auth-card">
          <div className="auth-card__header">
            <p className="eyebrow">Iniciar sesion</p>
            <h2>Ingreso al panel</h2>
            <p>Use su usuario institucional o correo registrado.</p>
          </div>
          {children}
        </section>
      </section>
    </main>
  )
}
