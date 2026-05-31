import { useEffect, useState } from 'react'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Input from '../../../../shared/components/Input'
import Table from '../../../../shared/components/Table'
import { getEstadoTone } from '../../../../shared/utils/formatters'

function buildValues(cupos) {
  return cupos.reduce((accumulator, item) => {
    accumulator[item.carrera_id] = item.cupo ?? ''
    return accumulator
  }, {})
}

export default function CuposForm({ gestion, cupos, loading, disabled = false, onSubmit }) {
  const [values, setValues] = useState(() => buildValues(cupos))
  const [error, setError] = useState('')

  useEffect(() => {
    setValues(buildValues(cupos))
  }, [cupos])

  function handleChange(carreraId, value) {
    setValues((current) => ({
      ...current,
      [carreraId]: value,
    }))
  }

  function handleSubmit(event) {
    event.preventDefault()

    if (disabled) {
      return
    }

    const payload = cupos
      .filter((item) => item.estado_carrera === 'ACTIVO' && values[item.carrera_id] !== '')
      .map((item) => ({
        carrera_id: item.carrera_id,
        cupo: Number(values[item.carrera_id]),
        estado: item.estado || 'ACTIVO',
      }))
      .filter((item) => item.cupo > 0)

    if (payload.length === 0) {
      setError('Ingrese al menos un cupo mayor a 0 para guardar.')
      return
    }

    setError('')
    onSubmit({ cupos: payload })
  }

  const columns = [
    { key: 'nombre', label: 'Carrera' },
    { key: 'codigo', label: 'Codigo' },
    {
      key: 'cupo',
      label: 'Cupo',
      render: (row) => (
        <Input
          label=""
          type="number"
          min="1"
          value={values[row.carrera_id] ?? ''}
          disabled={disabled || row.estado_carrera !== 'ACTIVO'}
          onChange={(event) => handleChange(row.carrera_id, event.target.value)}
          hint={row.estado_carrera !== 'ACTIVO' ? 'Carrera inactiva' : undefined}
        />
      ),
    },
    {
      key: 'estado_carrera',
      label: 'Estado',
      render: (row) => <Badge tone={getEstadoTone(row.estado_carrera)}>{row.estado_carrera}</Badge>,
    },
    {
      key: 'accion',
      label: 'Accion',
      render: (row) => (
        row.estado_carrera === 'ACTIVO'
          ? <span className="page-description">Editable</span>
          : <span className="page-description">No disponible</span>
      ),
    },
  ]

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <div className="selection-summary">
        <div className="selection-summary__meta">
          <Badge tone="info">{gestion?.codigo}</Badge>
          <Badge tone={getEstadoTone(gestion?.estado)}>{gestion?.estado}</Badge>
        </div>
      </div>

      <Table
        columns={columns}
        rows={cupos.map((item) => ({ ...item, id: item.carrera_id }))}
        emptyMessage="No existen carreras disponibles para esta gestion."
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      <Button type="submit" disabled={loading || disabled}>
        {loading ? 'Guardando...' : 'Guardar cupos'}
      </Button>
    </form>
  )
}
