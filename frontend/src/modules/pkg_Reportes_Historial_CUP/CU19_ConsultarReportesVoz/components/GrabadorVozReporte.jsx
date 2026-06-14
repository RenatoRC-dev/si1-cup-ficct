import { useEffect, useRef, useState } from 'react'
import Button from '../../../../shared/components/Button'
import { postReporteVozApi } from '../services/reportesVozApi'

function obtenerMimeType() {
  const candidatos = [
    'audio/webm;codecs=opus',
    'audio/webm',
    'audio/ogg',
  ]

  return candidatos.find((item) => window.MediaRecorder?.isTypeSupported?.(item)) || ''
}

export default function GrabadorVozReporte({
  filtros,
  onResultado,
  onError,
}) {
  const recorderRef = useRef(null)
  const streamRef = useRef(null)
  const chunksRef = useRef([])
  const enviarAudioRef = useRef(false)
  const [grabando, setGrabando] = useState(false)
  const [procesando, setProcesando] = useState(false)
  const [estadoTexto, setEstadoTexto] = useState('')

  useEffect(() => {
    return () => {
      streamRef.current?.getTracks()?.forEach((track) => track.stop())
    }
  }, [])

  async function iniciarGrabacion() {
    try {
      onError?.('')
      setEstadoTexto('Grabando...')

      const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
      const mimeType = obtenerMimeType()
      const recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream)

      chunksRef.current = []
      streamRef.current = stream
      recorderRef.current = recorder

      recorder.addEventListener('dataavailable', (event) => {
        if (event.data?.size) {
          chunksRef.current.push(event.data)
        }
      })

      recorder.addEventListener('stop', async () => {
        const blob = new Blob(chunksRef.current, { type: recorder.mimeType || 'audio/webm' })

        if (!enviarAudioRef.current) {
          setProcesando(false)
          setEstadoTexto('')
          chunksRef.current = []
          return
        }

        if (!blob.size) {
          setProcesando(false)
          setEstadoTexto('')
          return
        }

        try {
          setEstadoTexto('Procesando voz con IA...')
          const extension = blob.type.includes('ogg') ? 'ogg' : 'webm'
          const audio = new File([blob], `consulta-voz.${extension}`, { type: blob.type || 'audio/webm' })
          const response = await postReporteVozApi({ audio, filtros })
          setEstadoTexto('Generando reporte...')
          onResultado?.(response.data || null)
          setEstadoTexto('')
        } catch (requestError) {
          onError?.(requestError.message)
          setEstadoTexto('')
        } finally {
          setProcesando(false)
          chunksRef.current = []
        }
      })

      recorder.start()
      enviarAudioRef.current = false
      setGrabando(true)
    } catch {
      onError?.('No se pudo acceder al microfono.')
      setEstadoTexto('')
    }
  }

  function detenerYConsultar() {
    if (!recorderRef.current) {
      return
    }

    setGrabando(false)
    setProcesando(true)
    enviarAudioRef.current = true
    recorderRef.current.stop()
    streamRef.current?.getTracks()?.forEach((track) => track.stop())
  }

  function cancelar() {
    enviarAudioRef.current = false

    if (recorderRef.current?.state === 'recording') {
      recorderRef.current.stop()
    }

    setGrabando(false)
    setProcesando(false)
    setEstadoTexto('')
    chunksRef.current = []
    streamRef.current?.getTracks()?.forEach((track) => track.stop())
  }

  return (
    <div className="stack-sm">
      {estadoTexto ? <p className="feedback">{estadoTexto}</p> : null}

      <div className="page-actions">
        <Button onClick={iniciarGrabacion} disabled={grabando || procesando}>
          Iniciar dictado
        </Button>
        <Button variant="secondary" onClick={detenerYConsultar} disabled={!grabando || procesando}>
          Detener y consultar
        </Button>
        <Button variant="secondary" onClick={cancelar} disabled={procesando && !grabando}>
          Cancelar
        </Button>
      </div>
    </div>
  )
}
