export function getEstadoTone(estado) {
  switch (estado) {
    case 'ACTIVO':
    case 'HABILITADO':
    case 'VALIDO':
    case 'CONFIRMADO':
      return 'success'
    case 'PENDIENTE':
    case 'OBSERVADO':
    case 'PLANIFICADA':
    case 'EVALUACION':
    case 'ADMISION':
    case 'PUBLICADA':
    case 'CERRADA':
      return 'warning'
    case 'RECHAZADO':
      return 'danger'
    case 'INACTIVO':
    default:
      return 'neutral'
  }
}

export function formatTurnoLabel(turno) {
  switch (turno) {
    case 'MANANA':
      return 'Manana'
    case 'TARDE':
      return 'Tarde'
    case 'NOCHE':
      return 'Noche'
    default:
      return turno || '-'
  }
}

export function formatDiaSemanaLabel(dia) {
  switch (Number(dia)) {
    case 1:
      return 'Lunes'
    case 2:
      return 'Martes'
    case 3:
      return 'Miercoles'
    case 4:
      return 'Jueves'
    case 5:
      return 'Viernes'
    case 6:
      return 'Sabado'
    case 7:
      return 'Domingo'
    default:
      return '-'
  }
}
