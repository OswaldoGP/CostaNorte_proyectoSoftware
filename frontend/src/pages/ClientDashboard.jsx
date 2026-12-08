import ProjectList from '../components/ProjectList'
import { useAuth } from '../context/AuthContext'

export default function ClientDashboard() {
  const { user } = useAuth()

  return (
    <>
      <h1>Mis proyectos</h1>
      <p className="lead">Hola, {user.name}. Aquí ves solo tus proyectos.</p>
      {/* Parte 3: botón "Solicitar proyecto" */}
      <ProjectList emptyText="Todavía no tienes proyectos." />
    </>
  )
}
