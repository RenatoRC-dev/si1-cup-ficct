import { useEffect, useState } from 'react'
import { useAuth } from '../../../../app/AppProviders'
import Button from '../../../../shared/components/Button'
import PageHeader from '../../../../shared/components/PageHeader'
import Modal from '../../../../shared/components/Modal'
import UsuarioForm from '../components/UsuarioForm'
import UsuariosTable from '../components/UsuariosTable'
import {
  changeEstadoUsuarioApi,
  changeRolUsuarioApi,
  createUsuarioApi,
  getRolesApi,
  getUsuariosApi,
  updateUsuarioApi,
} from '../services/usuariosRolesApi'

export default function UsuariosRolesPage() {
  const { roles } = useAuth()
  const roleNames = roles.map((role) => role.nombre)
  const [usuarios, setUsuarios] = useState([])
  const [rolesDisponibles, setRolesDisponibles] = useState([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [modalOpen, setModalOpen] = useState(false)
  const [selectedUsuario, setSelectedUsuario] = useState(null)

  const canManage = roleNames.includes('ADMINISTRADOR_ACADEMICO')

  async function loadData() {
    try {
      setLoading(true)
      setError('')

      const [usuariosResponse, rolesResponse] = await Promise.all([
        getUsuariosApi(),
        getRolesApi(),
      ])

      setUsuarios(usuariosResponse.data || [])
      setRolesDisponibles(rolesResponse.data || [])
    } catch (loadError) {
      setError(loadError.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (canManage) {
      loadData()
    }
  }, [canManage])

  async function handleSubmit(formData) {
    try {
      setSaving(true)
      setError('')

      if (selectedUsuario) {
        const payload = { ...formData }
        const nuevoRolId = Number(payload.rol_id)
        delete payload.rol_id

        if (!payload.password) {
          delete payload.password
        }

        await updateUsuarioApi(selectedUsuario.id, payload)

        if (nuevoRolId && nuevoRolId !== selectedUsuario.roles?.[0]?.id) {
          await changeRolUsuarioApi(selectedUsuario.id, nuevoRolId)
        }
      } else {
        await createUsuarioApi({
          ...formData,
          rol_id: Number(formData.rol_id),
        })
      }

      setModalOpen(false)
      setSelectedUsuario(null)
      await loadData()
    } catch (saveError) {
      setError(saveError.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleEstado(usuario, estado) {
    try {
      await changeEstadoUsuarioApi(usuario.id, estado)
      await loadData()
    } catch (statusError) {
      setError(statusError.message)
    }
  }

  if (!canManage) {
    return <p className="feedback feedback--error">No tiene permisos para gestionar usuarios.</p>
  }

  return (
    <section className="stack-lg">
      <PageHeader
        eyebrow="Seguridad y control institucional"
        title="Usuarios y roles"
        description="Administración de cuentas internas, roles activos y estado de acceso."
        actions={(
          <Button
            onClick={() => {
              setSelectedUsuario(null)
              setModalOpen(true)
            }}
          >
            Nuevo usuario
          </Button>
        )}
      />

      {error && <p className="feedback feedback--error">{error}</p>}

      {loading ? (
        <p className="feedback">Cargando usuarios...</p>
      ) : (
        <UsuariosTable
          usuarios={usuarios}
          onEdit={(usuario) => {
            setSelectedUsuario(usuario)
            setModalOpen(true)
          }}
          onToggleEstado={(usuario) =>
            handleEstado(usuario, usuario.estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO')
          }
          onBloquear={(usuario) => handleEstado(usuario, 'BLOQUEADO')}
        />
      )}

      <Modal
        open={modalOpen}
        title={selectedUsuario ? 'Editar usuario' : 'Crear usuario'}
        size="lg"
        onClose={() => {
          setModalOpen(false)
          setSelectedUsuario(null)
        }}
      >
        <UsuarioForm
          usuario={selectedUsuario}
          roles={rolesDisponibles}
          onSubmit={handleSubmit}
          loading={saving}
        />
      </Modal>
    </section>
  )
}
