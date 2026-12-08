import { Route, Routes } from 'react-router-dom'
import Layout from './components/Layout'
import ProtectedRoute from './components/ProtectedRoute'
import Home from './pages/Home'
import Login from './pages/Login'
import Register from './pages/Register'
import ClientDashboard from './pages/ClientDashboard'
import ManagerDashboard from './pages/ManagerDashboard'

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="login" element={<Login />} />
        <Route path="registro" element={<Register />} />
        <Route path="panel" element={<ProtectedRoute role="cliente"><ClientDashboard /></ProtectedRoute>} />
        <Route path="gestor" element={<ProtectedRoute role="gestor"><ManagerDashboard /></ProtectedRoute>} />
        <Route path="*" element={<p className="note">Página no encontrada.</p>} />
      </Route>
    </Routes>
  )
}
