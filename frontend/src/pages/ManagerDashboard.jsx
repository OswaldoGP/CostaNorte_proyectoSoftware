import { useState } from 'react'
import { Link } from 'react-router-dom'
import AuditSection from '../components/AuditSection'
import ClientsPanel from '../components/ClientsPanel'
import DatabasePanel from '../components/DatabasePanel'
import ExchangeRatesPanel from '../components/ExchangeRatesPanel'
import ProjectList from '../components/ProjectList'
import Summary from '../components/Summary'

export default function ManagerDashboard() {
  const [tab, setTab] = useState('projects')

  return (
    <>
      <div className="head-row">
        <h1>Gestión</h1>
        <Link to="/gestor/proyectos/nuevo" className="btn">Nuevo proyecto</Link>
      </div>

      <div className="tabs" role="tablist">
        <button role="tab" aria-selected={tab === 'projects'} onClick={() => setTab('projects')}>Proyectos</button>
        <button role="tab" aria-selected={tab === 'clients'} onClick={() => setTab('clients')}>Clientes</button>
        <button role="tab" aria-selected={tab === 'rates'} onClick={() => setTab('rates')}>Divisas</button>
        <button role="tab" aria-selected={tab === 'summary'} onClick={() => setTab('summary')}>Resumen</button>
        <button role="tab" aria-selected={tab === 'audit'} onClick={() => setTab('audit')}>Auditoría</button>
        <button role="tab" aria-selected={tab === 'database'} onClick={() => setTab('database')}>Base de datos</button>
      </div>

      {tab === 'projects' && <ProjectList showOwner emptyText="Todavía no hay proyectos." />}
      {tab === 'clients' && <ClientsPanel />}
      {tab === 'rates' && <ExchangeRatesPanel />}
      {tab === 'summary' && <Summary />}
      {tab === 'audit' && <AuditSection />}
      {tab === 'database' && <DatabasePanel />}
    </>
  )
}
