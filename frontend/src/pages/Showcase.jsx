import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import '../showcase.css'

// Vista pública (Visitante). RN29: solo información comercial.
export default function Showcase() {
  const [q, setQ] = useState('')
  const [page, setPage] = useState(1)
  const [res, setRes] = useState(null)
  const [error, setError] = useState('')

  const load = useCallback(() => {
    return api(`/public/projects?q=${encodeURIComponent(q)}&page=${page}`)
      .then((r) => { setRes(r); setError('') })
      .catch((e) => setError(e.message))
  }, [q, page])

  useEffect(() => {
    const t = setTimeout(load, 200)
    return () => clearTimeout(t)
  }, [load])

  useLiveRefresh(load, { interval: 6000 })

  return (
    <>
      <h1>Proyectos entregados</h1>
      <p className="lead">Trabajos terminados que sus clientes decidieron compartir.</p>

      <input className="search" type="search" placeholder="Buscar por nombre, tipo o país" value={q}
        onChange={(e) => { setQ(e.target.value); setPage(1) }} aria-label="Buscar proyectos" />

      {error && <p className="error">{error}</p>}
      {res && res.data.length === 0 && (
        <p className="empty">{q ? 'No hay proyectos que coincidan con la búsqueda.' : 'Todavía no hay proyectos publicados.'}</p>
      )}

      <div className="showcase">
        {res?.data.map((p) => (
          <Link key={p.id} to={`/vitrina/${p.id}`} className="card showcase-card">
            <h2>{p.name}</h2>
            <div className="tags"><span>{p.software_type}</span><span>{p.country}</span></div>
            <p>{p.summary}</p>
            <div className="tags">{p.technologies.map((t) => <span key={t}>{t}</span>)}</div>
          </Link>
        ))}
      </div>

      {res?.meta.last_page > 1 && (
        <div className="pager">
          <button className="btn ghost" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button>
          <span>Página {res.meta.current_page} de {res.meta.last_page}</span>
          <button className="btn ghost" disabled={page >= res.meta.last_page} onClick={() => setPage(page + 1)}>Siguiente</button>
        </div>
      )}
    </>
  )
}
