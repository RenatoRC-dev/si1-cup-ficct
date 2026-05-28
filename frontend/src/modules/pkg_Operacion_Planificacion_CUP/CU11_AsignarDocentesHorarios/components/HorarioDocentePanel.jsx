import Card from '../../../../shared/components/Card'
import Table from '../../../../shared/components/Table'

export default function HorarioDocentePanel({ horario }) {
  const rows = horario?.asignaciones || []
  const columns = [
    { key: 'grupo', label: 'Grupo', render: (row) => row.grupo?.codigo || '-' },
    { key: 'materia', label: 'Materia', render: (row) => row.materia?.codigo || '-' },
    { key: 'dia_semana_nombre', label: 'Dia' },
    {
      key: 'bloque',
      label: 'Bloque',
      render: (row) => `${row.bloque_horario?.nombre || '-'} ${row.bloque_horario?.hora_inicio || '-'}-${row.bloque_horario?.hora_fin || '-'}`,
    },
    { key: 'aula', label: 'Aula', render: (row) => row.aula?.codigo || '-' },
  ]

  return (
    <Card className="card--soft card--padded stack-lg">
      <div className="stack-sm">
        <h3>{horario?.docente?.nombre_completo || 'Horario docente'}</h3>
        <p className="page-description">Consulta de asignaciones activas por docente.</p>
      </div>
      <Table columns={columns} rows={rows} emptyMessage="No hay asignaciones activas para este docente." />
    </Card>
  )
}
