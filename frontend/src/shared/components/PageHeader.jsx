export default function PageHeader({ eyebrow, title, description, actions = null }) {
  return (
    <header className="page-header">
      <div className="stack-sm">
        {eyebrow && <p className="eyebrow">{eyebrow}</p>}
        <h1 className="page-title">{title}</h1>
        {description && <p className="page-description">{description}</p>}
      </div>
      {actions && <div className="page-header__actions">{actions}</div>}
    </header>
  )
}
