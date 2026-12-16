import { Fragment, useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import { ACTION_LABELS, formatDate } from '../utils'
import '../audit.css'

// RN30: registros inmutables. Un error se corrige con un nuevo registro.
export default function AuditPanel() {
  const [filters, setFilters] = useState({ action: '', project_id: '', from: '', to: '' })
  const [page, setPage] = useState(1)
  const [res, setRes] = useState(null)
  const [error, setError] = useState('')
  const [fixing, setFixing] = useState(null)
  const [note, setNote] = useState('')
  const [msg, setMsg] = useState(null)

  const load = useCallback(() => {
    const params = new URLSearchParams({ page })
    Object.entries(filters).forEach(([k, v]) => v && params.set(k, v))
    return api(`/gestor/audit-logs?${params}`)
      .then((r) => { setRes(r); setError('') })
      .catch((e) => setError(Object.values(e.errors ?? {})[0]?.[0] ?? e.message))
  }, [filters, page])

  useEffect(() => {
    const t = setTimeout(load, 300)
    return () => clearTimeout(t)
  }, [load])

  useLiveRefresh(load, { interval: 5000 })

  const setFilter = (k) => (e) => { setFilters({ ...filters, [k]: e.target.value }); setPage(1) }

  const saveCorrection = async (e) => {
    e.preventDefault()
    setMsg(null)
    try {
      await api('/gestor/audit-logs/corrections', { method: 'POST', body: { audit_log_id: fixing, note } })
      setMsg({ type: 'ok', text: 'Corrección registrada como un nuevo registro.' })
      setFixing(null)
      setNote('')
      load()
    } catch (err) {
      setMsg({ type: 'error', text: Object.values(err.errors ?? {})[0]?.[0] ?? err.message })
    }
  }

  return (
    <>
      <p className="hint">Los registros no se editan ni se eliminan. Si hay un error, se agrega una corrección nueva.</p>

      <div className="filters">
        <select value={filters.action} onChange={setFilter('action')} aria-label="Acción">
          <option value="">Todas las acciones</option>
          {res?.actions.map((a) => <option key={a} value={a}>{ACTION_LABELS[a] ?? a}</option>)}
        </select>
        <input className="search" style={{ flex: '0 1 9rem' }} type="number" min="1" placeholder="Proyecto #"
          value={filters.project_id} onChange={setFilter('project_id')} aria-label="Número de proyecto" />
        <label className="inline-form">Desde <input type="date" value={filters.from} onChange={setFilter('from')} /></label>
        <label className="inline-form">Hasta <input type="date" value={filters.to} onChange={setFilter('to')} /></label>
      </div>

      {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}
      {error && <p className="error">{error}</p>}
      {res && res.data.length === 0 && <p className="empty">No hay registros con esos filtros.</p>}

      {res && res.data.length > 0 && (
        <div className="table-wrap">
          <table>
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Proyecto</th><th>Detalle</th><th /></tr></thead>
            <tbody>
              {res.data.map((r) => (
                <Fragment key={r.id}>
                  <tr>
                    <td>{formatDate(r.created_at)}</td>
                    <td>{r.user_name ?? (r.user_id ? `#${r.user_id}` : 'Sistema')}</td>
                    <td>{ACTION_LABELS[r.action] ?? r.action}</td>
                    <td>{r.project_id ? <Link className="row-link" to={`/proyectos/${r.project_id}`}>#{r.project_id}</Link> : '—'}</td>
                    <td className="log-details">
                      {r.details ? <details><summary>Ver</summary><pre>{JSON.stringify(r.details, null, 2)}</pre></details> : '—'}
                    </td>
                    <td><button className="btn ghost small" onClick={() => { setFixing(r.id); setNote('') }}>Corregir</button></td>
                  </tr>
                  {fixing === r.id && (
                    <tr>
                      <td colSpan={6}>
                        <form className="inline-form" onSubmit={saveCorrection}>
                          <input className="search" style={{ margin: 0, flex: '1 1 18rem' }} required value={note}
                            onChange={(e) => setNote(e.target.value)} placeholder="¿Qué se corrige del registro?" aria-label="Nota de corrección" />
                          <button className="btn small">Registrar corrección</button>
                          <button type="button" className="btn ghost small" onClick={() => setFixing(null)}>Cancelar</button>
                        </form>
                      </td>
                    </tr>
                  )}
                </Fragment>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {res?.meta.last_page > 1 && (
        <div className="pager">
          <button className="btn ghost" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button>
          <span>Página {res.meta.current_page} de {res.meta.last_page} · {res.meta.total} registros</span>
          <button className="btn ghost" disabled={page >= res.meta.last_page} onClick={() => setPage(page + 1)}>Siguiente</button>
        </div>
      )}
    </>
  )
}
