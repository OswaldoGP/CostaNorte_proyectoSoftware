import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { BRAND, homeFor } from '../utils'

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  const handleLogout = async () => {
    await logout()
    navigate('/')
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
