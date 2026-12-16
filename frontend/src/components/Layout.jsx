import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { BRAND, homeFor } from '../utils'

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  const handleLogout = async () => {
    navigate('/', { replace: true })   // primero salimos de la ruta protegida...
    await logout()                     // ...y despues se cierra la sesion
  }

  return (
    <>
      <header className="topbar">
        <Link to="/" className="brand">{BRAND}</Link>
        <nav>
          <NavLink to="/vitrina">Proyectos entregados</NavLink>
          {user ? (
            <>
              <NavLink to={homeFor(user)}>{user.role === 'gestor' ? 'Gestión' : 'Mis proyectos'}</NavLink>
              <span className="live-pill" title="Sincronización automática activa"><span className="live-dot" aria-hidden="true" />En vivo</span>
              <span className="who">{user.name}</span>
              <button className="btn ghost" onClick={handleLogout}>Cerrar sesión</button>
            </>
          ) : (
            <>
              <NavLink to="/login">Iniciar sesión</NavLink>
              <Link to="/registro" className="btn">Crear cuenta</Link>
            </>
          )}
        </nav>
      </header>
      <main className="page">
        <Outlet />
      </main>
    </>
  )
}
