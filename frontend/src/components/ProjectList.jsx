import { useEffect, useState } from 'react'
import { api } from '../api'
import { STATUS } from '../utils'

// Lista con buscador. La API ya aplica el aislamiento de datos (RN04).
export default function ProjectList({ showOwner = false, emptyText }) {
  const [q, setQ] = useState('')
  const [page, setPage] = useState(1)
  const [result, setResult] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    const t = setTimeout(() => {
      api(`/projects?q=${encodeURIComponent(q)}&page=${page}`)
        .then((r) => { setResult(r); setError('') })
        .catch((e) => setError(e.message))
    }, 300)
    return () => clearTimeout(t)
  }, [q, page])

  const projects = result?.data ?? []

  return (
    <section>
      <input
        className="search"
        type="search"
        placeholder="Buscar por nombre, tipo, país o estado"
        value={q}
        onChange={(e) => { setQ(e.target.value); setPage(1) }}
        aria-label="Buscar proyectos"
      />

      {error && <p className="error">{error}</p>}
      {!error && result && projects.length === 0 && (
        <p className="empty">{q ? 'No hay proyectos que coincidan con la búsqueda.' : emptyText}</p>
      )}

      {projects.length > 0 && (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Proyecto</th>
                {showOwner && <th>Cliente</th>}
                <th>Tipo</th>
                <th>País</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              {projects.map((p) => (
                <tr key={p.id}>
                  <td>{p.name}</td>
                  {showOwner && <td>{p.user?.name}</td>}
                  <td>{p.software_type}</td>
                  <td>{p.country}</td>
                  <td><span className={`chip s-${p.status}`}>{STATUS[p.status] ?? p.status}</span></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {result && result.last_page > 1 && (
        <div className="pager">
          <button className="btn ghost" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button>
          <span>Página {result.current_page} de {result.last_page}</span>
          <button className="btn ghost" disabled={page >= result.last_page} onClick={() => setPage(page + 1)}>Siguiente</button>
        </div>
      )}
    </section>
  )
}
