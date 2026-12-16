import { useCallback, useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../api'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import '../showcase.css'

export default function ShowcaseDetail() {
  const { id } = useParams()
  const [p, setP] = useState(null)
  const [error, setError] = useState('')

  const load = useCallback(() => {
    return api(`/public/projects/${id}`)
      .then((d) => { setP(d); setError('') })
      .catch((e) => setError(e.status === 404 ? 'Este proyecto no está disponible.' : e.message))
  }, [id])

  useEffect(() => { load() }, [load])
  useLiveRefresh(load, { interval: 6000 })

  if (error) return <><p className="error">{error}</p><Link to="/vitrina">← Ver todos los proyectos</Link></>
  if (!p) return <p className="note">Cargando…</p>

  return (
    <>
      <p><Link to="/vitrina">← Proyectos entregados</Link></p>
      <h1>{p.name}</h1>
      <div className="tags" style={{ marginBottom: '1rem' }}>
        <span>{p.software_type}</span><span>{p.country}</span>
        {p.technologies.map((t) => <span key={t}>{t}</span>)}
      </div>
      <p style={{ maxWidth: '44rem' }}>{p.summary}</p>

      {p.preview_url && (
        <>
          <h2>Previsualización</h2>
          {/* sandbox sin allow-same-origin: la demo no puede acceder a esta página */}
          <iframe className="preview-frame" src={p.preview_url} title={`Previsualización de ${p.name}`}
            sandbox="allow-scripts allow-forms" referrerPolicy="no-referrer" loading="lazy" />
          <p className="hint">
            ¿No carga? <a href={p.preview_url} target="_blank" rel="noopener noreferrer">Ábrela en una pestaña nueva</a>.
          </p>
        </>
      )}
    </>
  )
}
