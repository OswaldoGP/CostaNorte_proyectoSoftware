import { useEffect, useState } from 'react'
import { api } from '../api'
import { STATUS } from '../utils'
import '../projects.css'

// RN08: clasificación por país, tecnologías, estado y divisa.
export default function Summary() {
  const [data, setData] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api('/gestor/projects/summary').then(setData).catch((e) => setError(e.message))
  }, [])

  if (error) return <p className="error">{error}</p>
  if (!data) return <p className="note">Cargando…</p>
  if (data.total === 0) return <p className="empty">Cuando haya proyectos verás aquí cómo se reparten.</p>

  const block = (title, rows, label) => (
    <div className="card">
      <h3>{title}</h3>
      <ul>
        {rows.map((r) => (
          <li key={label(r)}><span>{label(r)}</span><strong>{r.total}</strong></li>
        ))}
      </ul>
    </div>
  )

  return (
    <>
      <p className="lead">{data.total} proyectos en total.</p>
      <div className="stats">
        {block('Por país', data.by_country, (r) => r.country)}
        {block('Por tecnología', data.by_technology, (r) => r.name)}
        {block('Por estado', data.by_status, (r) => STATUS[r.status] ?? r.status)}
        {block('Por divisa', data.by_currency, (r) => r.code)}
      </div>
      <p className="hint" style={{ marginTop: '1rem' }}>
        Los estimados son referencias del cliente en su propia divisa. La clasificación por
        cotización oficial se añade con el módulo de cotización.
      </p>
    </>
  )
}
