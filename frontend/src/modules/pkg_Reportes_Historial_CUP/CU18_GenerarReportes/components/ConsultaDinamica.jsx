import Button from '../../../../shared/components/Button'
import Input from '../../../../shared/components/Input'

export default function ConsultaDinamica({
  consulta,
  onChange,
  onSubmit,
  loading = false,
}) {
  return (
    <form
      className="stack-md"
      onSubmit={(event) => {
        event.preventDefault()
        onSubmit?.()
      }}
    >
      <Input
        label="Consulta dinamica"
        value={consulta}
        onChange={(event) => onChange(event.target.value)}
        placeholder="Dame los 3 estudiantes con mejor nota"
        hint="Use consultas seguras como ranking, aprobados, reprobados, aulas libres o demanda."
      />

      <div className="page-actions">
        <Button type="submit" disabled={loading || !consulta.trim()}>
          {loading ? 'Consultando...' : 'Ejecutar consulta'}
        </Button>
      </div>
    </form>
  )
}
