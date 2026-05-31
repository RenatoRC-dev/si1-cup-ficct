import { useEffect, useState } from 'react'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'
import Select from '../../../../shared/components/Select'

function buildRows(postulante, requisitos) {
  return (requisitos || []).map((requisito) => {
    const actual = (postulante?.requisitos || []).find((item) => item.requisito_id === requisito.id)

    return {
      requisito_id: requisito.id,
      nombre: requisito.nombre,
      obligatorio: requisito.obligatorio,
      estado: actual?.estado || 'PENDIENTE',
      observacion: actual?.observacion || '',
    }
  })
}

export default function RequisitosPanel({ postulante, requisitos, onSubmit, loading }) {
  const [rows, setRows] = useState(() => buildRows(postulante, requisitos))

  useEffect(() => {
    setRows(buildRows(postulante, requisitos))
  }, [postulante, requisitos])

  function handleChange(index, field, value) {
    setRows((current) => current.map((row, rowIndex) => (
      rowIndex === index ? { ...row, [field]: value } : row
    )))
  }

  function handleSubmit(event) {
    event.preventDefault()
    onSubmit({
      requisitos: rows.map((row) => ({
        requisito_id: row.requisito_id,
        estado: row.estado,
        observacion: row.observacion || null,
      })),
    })
  }

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <Card className="card--soft card--padded stack-lg">
        <div className="stack-sm">
          <h3>Requisitos documentales</h3>
          <p className="page-description">
            Los requisitos obligatorios deben quedar validados antes de habilitar la inscripcion.
          </p>
        </div>

        {rows.map((row, index) => (
          <Card key={row.requisito_id} className="card--soft card--padded stack-sm">
            <strong>
              {row.nombre}
              {row.obligatorio ? ' *' : ''}
            </strong>
            <Select
              label="Estado"
              name={`estado_${row.requisito_id}`}
              value={row.estado}
              onChange={(event) => handleChange(index, 'estado', event.target.value)}
              options={[
                { value: 'PENDIENTE', label: 'Pendiente' },
                { value: 'VALIDO', label: 'Valido' },
                { value: 'OBSERVADO', label: 'Observado' },
                { value: 'RECHAZADO', label: 'Rechazado' },
              ]}
            />
            <Input
              as="textarea"
              label="Observacion"
              rows="2"
              value={row.observacion}
              onChange={(event) => handleChange(index, 'observacion', event.target.value)}
            />
          </Card>
        ))}
      </Card>

      <Button type="submit" disabled={loading}>
        {loading ? 'Guardando...' : 'Guardar requisitos'}
      </Button>
    </form>
  )
}
