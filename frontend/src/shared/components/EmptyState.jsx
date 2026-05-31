import Card from './Card'

export default function EmptyState({
  title = 'No existen registros disponibles.',
  description = 'Seleccione una opcion para continuar.',
  action = null,
  className = '',
}) {
  return (
    <Card className={`card--soft card--padded empty-panel ${className}`.trim()}>
      <div className="stack-sm">
        <h3 className="empty-panel__title">{title}</h3>
        <p className="empty-panel__description">{description}</p>
      </div>
      {action}
    </Card>
  )
}
