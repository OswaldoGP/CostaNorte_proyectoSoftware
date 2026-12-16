import { useCallback, useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'
import { useCatalogs } from '../hooks/useCatalogs'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import { STATUS, formatMoney } from '../utils'
import '../projects.css'

const QUICK_STATUSES = ['', 'solicitado', 'cotizado', 'anticipo_recibido', 'en_desarrollo', 'pendiente_pago', 'pagado', 'entregado']

// Lista con buscador. La API aplica el aislamiento (RN04). El gestor ademas filtra (RN08).
export default function ProjectList({ showOwner = false, emptyText }) {
  const catalogs = useCatalogs()
  const [q, setQ] = useState('')
  const [filters, setFilters] = useState({ country: '', status: '', technology_id: '' })
  const [page, setPage] = useState(1)
  const [result, setResult] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const prevQ = useRef(q)

  const fetchProjects = useCallback((silent = false) => {
    if (!silent) setLoading(true)
    const params = new URLSearchParams({ page })
    if (q) params.set('q', q)
    Object.entries(filters).forEach(([k, v]) => v && params.set(k, v))
    return api(`/projects?${params}`)
      .then((r) => { setResult(r); setError('') })
      .catch((e) => { if (!silent) setError(e.message) })
      .finally(() => { if (!silent) setLoading(false) })
  }, [q, filters, page])

  useEffect(() => {
    const delay = prevQ.current !== q ? 250 : 0
    prevQ.current = q
    const t = setTimeout(() => { fetchProjects(false) }, delay)
    return () => clearTimeout(t)
  }, [q, fetchProjects])

  useLiveRefresh(() => fetchProjects(true), { interval: 4000 })

  const setFilter = (key) => (e) => { setFilters({ ...filters, [key]: e.target.value }); setPage(1) }
  const pickStatus = (status) => { setFilters({ ...filters, status }); setPage(1) }
  const projects = result?.data ?? []
  const hasFilters = q || Object.values(filters).some(Boolean)

  return (
    <section>
      <div className="filters">
        <input
          className="search"
          type="search"
          placeholder="Buscar por nombre, tipo, país o estado"
          value={q}
          onChange={(e) => { setQ(e.target.value); setPage(1) }}
          aria-label="Buscar proyectos"
        />
        {showOwner && catalogs && (
          <>
            <select value={filters.country} onChange={setFilter('country')} aria-label="Filtrar por país">
              <option value="">Todos los países</option>
              {catalogs.countries.map((c) => <option key={c}>{c}</option>)}
            </select>
            <select value={filters.technology_id} onChange={setFilter('technology_id')} aria-label="Filtrar por tecnología">
              <option value="">Todas las tecnologías</option>
              {catalogs.technologies.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
            </select>
            <select value={filters.status} onChange={setFilter('status')} aria-label="Filtrar por estado">
              <option value="">Todos los estados</option>
              {Object.entries(catalogs.statuses).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </>
        )}
      </div>

      {showOwner && (
        <div className="status-pills" role="group" aria-label="Filtro rápido por estado">
          {QUICK_STATUSES.map((st) => (
            <button
              key={st || 'all'}
              type="button"
              aria-pressed={filters.status === st}
              onClick={() => pickStatus(st)}
            >
              {st ? STATUS[st] : 'Todos'}
            </button>
          ))}
        </div>
      )}

      {error && <p className="error">{error}</p>}
      {!error && !result && loading && <p className="note">Cargando proyectos…</p>}
      {!error && result && projects.length === 0 && (
        <p className="empty">{hasFilters ? 'No hay proyectos que coincidan con la búsqueda.' : emptyText}</p>
      )}

      {projects.length > 0 && (
        <div className="table-wrap">
          <table className="projects-table">
            <thead>
              <tr>
                <th>Proyecto</th>
                {showOwner && <th>Cliente</th>}
                <th>Tipo</th>
                <th>País</th>
                <th>Estimado del cliente</th>
                <th>Estado</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {projects.map((p) => (
                <tr key={p.id}>
                  <td><Link className="row-link" to={`/proyectos/${p.id}`}>{p.name}</Link></td>
                  {showOwner && <td>{p.owner?.name}</td>}
                  <td>{p.software_type}</td>
                  <td>{p.country}</td>
                  <td>{formatMoney(p.client_estimate, p.currency)}</td>
                  <td><span className={`chip s-${p.status}`}>{STATUS[p.status] ?? p.status}</span></td>
                  <td className="right"><Link className="row-link" to={`/proyectos/${p.id}`}>Gestionar →</Link></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {result?.meta?.last_page > 1 && (
        <div className="pager">
          <button className="btn ghost" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button>
          <span>Página {result.meta.current_page} de {result.meta.last_page}</span>
          <button className="btn ghost" disabled={page >= result.meta.last_page} onClick={() => setPage(page + 1)}>Siguiente</button>
        </div>
      )}
    </section>
  )
}
