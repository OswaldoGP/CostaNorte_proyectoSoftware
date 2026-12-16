import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { homeFor } from '../utils'

// RN01: acceso segun rol. <ProtectedRoute role="gestor">...</ProtectedRoute>
export default function ProtectedRoute({ role, children }) {
  const { user, loading } = useAuth()

  if (loading) return <p className="note">Cargando…</p>
  if (!user) return <Navigate to="/login" replace />
  if (role && user.role !== role) return <Navigate to={homeFor(user)} replace />
  return children
}
