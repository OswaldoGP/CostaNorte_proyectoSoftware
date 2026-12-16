import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { useLiveRefresh } from '../hooks/useLiveRefresh'

const EMPTY = { name: '', phone: '', email: '' }

// RN03: registro asistido (el cliente no tiene contraseña ni sesión)
export default function ClientsPanel() {
  const [clients, setClients] = useState([])
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => api('/gestor/clients').then(setClients).catch(() => {}), [])
  useEffect(() => { load() }, [load])
  useLiveRefresh(load, { interval: 6000, enabled: !busy })

  const set = (f) => (e) => setForm({ ...form, [f]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    setMessage('')
    try {
      const c = await api('/gestor/clients', { method: 'POST', body: form })
      setMessage(`Cliente ${c.name} registrado.`)
      setForm(EMPTY)
      load()
    } catch (err) {
      if (err.status === 422) setErrors(err.errors)
      else setMessage(err.message)
    } finally {
      setBusy(false)
    }
  }

  const input = (name, label, type = 'text') => (
    <label>{label}
      <input type={type} required value={form[name]} onChange={set(name)} aria-invalid={Boolean(errors[name])} />
      {errors[name] && <span className="error">{errors[name][0]}</span>}
    </label>
  )

  return (
    <div className="two-col">
      <form className="card form" onSubmit={submit}>
        <h2>Registrar cliente</h2>
        <p className="hint">Para quien prefiere no crear cuenta. Queda registrado en auditoría.</p>
        {message && <p className="ok" role="status">{message}</p>}
        {input('name', 'Nombre')}
        {input('phone', 'Teléfono', 'tel')}
        {input('email', 'Correo', 'email')}
        <button className="btn" disabled={busy}>{busy ? 'Guardando…' : 'Registrar cliente'}</button>
      </form>

      <div>
        <h2>Clientes</h2>
        {clients.length === 0 ? (
          <p className="empty">Aún no hay clientes registrados.</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Proyectos</th><th>Alta</th></tr>
              </thead>
              <tbody>
                {clients.map((c) => (
                  <tr key={c.id}>
                    <td>{c.name}</td>
                    <td>{c.email}</td>
                    <td>{c.phone}</td>
                    <td>{c.projects_count}</td>
                    <td>{c.created_by ? 'Asistida' : 'Propia'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  )
}
