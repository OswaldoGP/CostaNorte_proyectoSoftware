import { Route, Routes } from 'react-router-dom'
import Layout from './components/Layout'
import ProtectedRoute from './components/ProtectedRoute'
import Home from './pages/Home'
import Login from './pages/Login'
import Register from './pages/Register'
import ClientDashboard from './pages/ClientDashboard'
import ManagerDashboard from './pages/ManagerDashboard'
import ProjectForm from './pages/ProjectForm'
import ProjectDetail from './pages/ProjectDetail'
import Showcase from './pages/Showcase'
import ShowcaseDetail from './pages/ShowcaseDetail'

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="login" element={<Login />} />
        <Route path="registro" element={<Register />} />

        {/* Vista pública (Visitante) */}
        <Route path="vitrina" element={<Showcase />} />
        <Route path="vitrina/:id" element={<ShowcaseDetail />} />

        <Route path="panel" element={<ProtectedRoute role="cliente"><ClientDashboard /></ProtectedRoute>} />
        <Route path="panel/proyectos/nuevo" element={<ProtectedRoute role="cliente"><ProjectForm /></ProtectedRoute>} />

        <Route path="gestor" element={<ProtectedRoute role="gestor"><ManagerDashboard /></ProtectedRoute>} />
        <Route path="gestor/proyectos/nuevo" element={<ProtectedRoute role="gestor"><ProjectForm /></ProtectedRoute>} />

        {/* Cliente y gestor; el backend decide que proyectos puede ver cada uno (RN04) */}
        <Route path="proyectos/:id" element={<ProtectedRoute><ProjectDetail /></ProtectedRoute>} />
        <Route path="proyectos/:id/editar" element={<ProtectedRoute><ProjectForm /></ProtectedRoute>} />

        <Route path="*" element={<p className="note">Página no encontrada.</p>} />
      </Route>
    </Routes>
  )
}
