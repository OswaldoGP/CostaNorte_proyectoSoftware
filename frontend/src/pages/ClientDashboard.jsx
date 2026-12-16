import { Link } from 'react-router-dom'
import ProjectList from '../components/ProjectList'
import { useAuth } from '../context/AuthContext'

export default function ClientDashboard() {
  const { user } = useAuth()

  return (
    <>
      <div className="head-row">
        <div>
          <h1>Mis proyectos</h1>
          <p className="lead" style={{ margin: 0 }}>Hola, {user.name}. Aquí ves solo tus proyectos.</p>
        </div>
        <Link to="/panel/proyectos/nuevo" className="btn">Solicitar proyecto</Link>
      </div>
      <ProjectList emptyText="Todavía no tienes proyectos. Solicita el primero." />
    </>
  )
}
