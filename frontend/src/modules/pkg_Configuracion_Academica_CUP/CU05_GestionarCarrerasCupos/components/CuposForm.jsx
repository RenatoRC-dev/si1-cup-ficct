import { useEffect, useState } from 'react'
import Badge from '../../../../shared/components/Badge'
import Button from '../../../../shared/components/Button'
import Card from '../../../../shared/components/Card'
import Input from '../../../../shared/components/Input'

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

  return (
    <form className="stack-lg" onSubmit={handleSubmit}>
      <div className="actions">
        <Badge tone="info">{gestion?.codigo}</Badge>
        <Badge tone="neutral">{gestion?.estado}</Badge>
      </div>

      <div className="stack-md">
        {cupos.map((item) => (
          <Card key={item.carrera_id} className="card--soft card--padded stack-sm">
            <div className="actions">
              <strong>{item.nombre}</strong>
              <Badge tone={item.estado_carrera === 'ACTIVO' ? 'success' : 'neutral'}>
                {item.estado_carrera}
              </Badge>
            </div>
            <p className="page-description">Código {item.codigo}</p>
            <Input
              label="Cupo"
              type="number"
              min="1"
              value={values[item.carrera_id] ?? ''}
              disabled={disabled || item.estado_carrera !== 'ACTIVO'}
              onChange={(event) => handleChange(item.carrera_id, event.target.value)}
              hint={item.estado_carrera !== 'ACTIVO' ? 'La carrera está inactiva.' : undefined}
            />
          </Card>
        ))}
      </div>

      {error && <p className="feedback feedback--error">{error}</p>}

      <Button type="submit" disabled={loading || disabled}>
        {loading ? 'Guardando...' : 'Guardar cupos'}
      </Button>
    </form>
  )
}
