import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { homeFor } from '../utils'

const EMPTY = { name: '', phone: '', email: '', password: '', password_confirmation: '' }

export default function Register() {
  const { user, register } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})
  const [general, setGeneral] = useState('')
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to={homeFor(user)} replace />

  const set = (field) => (e) => setForm({ ...form, [field]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    setGeneral('')
    try {
      const u = await register(form)
      navigate(homeFor(u))
    } catch (err) {
      if (err.status === 422) setErrors(err.errors)
      else setGeneral(err.message)
    } finally {
      setBusy(false)
    }
  }

  const field = (name, label, type = 'text', autoComplete) => (
    <label>{label}
      <input type={type} required autoComplete={autoComplete} value={form[name]} onChange={set(name)}
        aria-invalid={Boolean(errors[name])} />
      {errors[name] && <span className="error">{errors[name][0]}</span>}
    </label>
  )

  return (
    <form className="card form" onSubmit={submit}>
      <h1>Crear cuenta</h1>
      {general && <p className="error" role="alert">{general}</p>}

      {field('name', 'Nombre', 'text', 'name')}
      {field('phone', 'Teléfono', 'tel', 'tel')}
      {field('email', 'Correo', 'email', 'email')}
      {field('password', 'Contraseña (mínimo 8 caracteres)', 'password', 'new-password')}
      {field('password_confirmation', 'Repite la contraseña', 'password', 'new-password')}

      <button className="btn" disabled={busy}>{busy ? 'Creando cuenta…' : 'Crear cuenta'}</button>
      <p className="alt">¿Ya tienes cuenta? <Link to="/login">Inicia sesión</Link></p>
    </form>
  )
}
