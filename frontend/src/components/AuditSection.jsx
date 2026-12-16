import { useState } from 'react'
import AuditPanel from './AuditPanel'
import ReportsPanel from './ReportsPanel'
import '../audit.css'

export default function AuditSection() {
  const [view, setView] = useState('reports')

  return (
    <>
      <div className="subtabs">
        <button aria-pressed={view === 'reports'} onClick={() => setView('reports')}>Reportes</button>
        <button aria-pressed={view === 'log'} onClick={() => setView('log')}>Registro de acciones</button>
      </div>
      {view === 'reports' ? <ReportsPanel /> : <AuditPanel />}
    </>
  )
}
