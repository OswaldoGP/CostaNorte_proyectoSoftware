import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import { formatDate, formatDay } from '../utils'
import '../audit.css'

const ORIGIN = { cotizacion: 'Cotizaciones', pago: 'Pagos', extra: 'Extras', otro: 'Otros' }
const MXN = (v) => `$${Number(v).toLocaleString('es-MX', { minimumFractionDigits: 2 })}`

function ReportDetail({ report, onClose }) {
  const s = report.summary
  const byCurrency = Object.entries(s.conversions.by_currency)

  return (
    <div className="stack">
      <div className="head-row">
        <h2 style={{ margin: 0 }}>Reporte del {formatDay(report.period_start)} al {formatDay(report.period_end)}</h2>
        <button className="btn ghost" onClick={onClose}>Volver a la lista</button>
      </div>

      <div className="report-grid">
        <div className="card"><strong>{s.quotes.count}</strong><span>Cotizaciones</span></div>
        <div className="card"><strong>{s.conversions.count}</strong><span>Conversiones</span></div>
        <div className="card"><strong>{s.extras.count}</strong><span>Extras (prom. {s.extras.average_percent}%)</span></div>
        <div className="card"><strong>{s.anomalies.length}</strong><span>Alertas</span></div>
      </div>

      <div className="card">
        <h3 style={{ marginTop: 0 }}>Alertas</h3>
        {s.anomalies.length === 0 ? (
          <p className="empty" style={{ margin: 0 }}>Sin alertas en este periodo.</p>
        ) : (
          <ul className="alerts">{s.anomalies.map((a, i) => <li key={i}>{a.message}</li>)}</ul>
        )}
        <p className="hint" style={{ marginTop: '.75rem' }}>
          Se alerta con extras mayores a {s.thresholds.extra_percent}%, cotizaciones en versión {s.thresholds.quote_versions} o más
          y cambios de tasa de {s.thresholds.rate_change_percent}% o más.
        </p>
      </div>

      <div className="card">
        <h3 style={{ marginTop: 0 }}>Cotizaciones</h3>
        {s.quotes.items.length === 0 ? <p className="empty" style={{ margin: 0 }}>No hubo cotizaciones.</p> : (
          <div className="table-wrap">
            <table>
              <thead><tr><th>Proyecto</th><th>Versión</th><th>Estado</th><th>Tasa</th><th className="right">Total</th><th>Gestor</th></tr></thead>
              <tbody>
                {s.quotes.items.map((q, i) => (
                  <tr key={i}>
                    <td>#{q.project_id}</td><td>v{q.version}</td><td>{q.status}</td>
                    <td>{Number(q.exchange_rate)} {q.currency}</td>
                    <td className="right">{Number(q.total).toLocaleString('es-MX', { minimumFractionDigits: 2 })} {q.currency}</td>
                    <td>{q.author}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="card">
        <h3 style={{ marginTop: 0 }}>Conversiones de divisa</h3>
        {byCurrency.length === 0 ? <p className="empty" style={{ margin: 0 }}>No hubo conversiones.</p> : (
          <div className="table-wrap">
            <table>
              <thead><tr><th>Divisa</th><th>Conversiones</th><th>Tasa mínima</th><th>Tasa máxima</th></tr></thead>
              <tbody>
                {byCurrency.map(([code, c]) => (
                  <tr key={code}><td>{code}</td><td>{c.count}</td><td>{c.min_rate}</td><td>{c.max_rate}</td></tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {Object.keys(s.conversions.by_origin).length > 0 && (
          <p className="hint" style={{ marginTop: '.75rem' }}>
            Origen: {Object.entries(s.conversions.by_origin).map(([o, n]) => `${ORIGIN[o] ?? o} ${n}`).join(' · ')}
          </p>
        )}
      </div>

      <div className="card">
        <h3 style={{ marginTop: 0 }}>Porcentajes extra</h3>
        {s.extras.items.length === 0 ? <p className="empty" style={{ margin: 0 }}>No hubo extras.</p> : (
          <div className="table-wrap">
            <table>
              <thead><tr><th>Proyecto</th><th>Origen</th><th>%</th><th>Justificación</th></tr></thead>
              <tbody>
                {s.extras.items.map((e, i) => (
                  <tr key={i}><td>#{e.project_id}</td><td>{e.origin}</td><td>{Number(e.percent)}%</td><td>{e.justification}</td></tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {s.extras.count > 0 && <p className="hint" style={{ marginTop: '.75rem' }}>Promedio {s.extras.average_percent}% · máximo {s.extras.max_percent}%</p>}
      </div>

      {s.rates.changes.length > 0 && (
        <div className="card">
          <h3 style={{ marginTop: 0 }}>Cambios de tasa</h3>
          <div className="table-wrap">
            <table>
              <thead><tr><th>Divisa</th><th>Anterior</th><th>Nueva</th><th>Cambio</th></tr></thead>
              <tbody>
                {s.rates.changes.map((r, i) => (
                  <tr key={i}>
                    <td>{r.currency}</td><td>{r.previous ? Number(r.previous) : '—'}</td><td>{Number(r.rate)}</td>
                    <td>{r.change_percent == null ? '—' : `${r.change_percent}%`}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {Object.keys(s.quotes.total_by_currency).length > 0 && (
        <p className="hint">Total cotizado: {Object.entries(s.quotes.total_by_currency).map(([c, t]) => `${MXN(t).replace('$', '')} ${c}`).join(' · ')}</p>
      )}
    </div>
  )
}

// RN31/RN32: reportes cada 3 dias, solo para gestores.
export default function ReportsPanel() {
  const [list, setList] = useState(null)
  const [open, setOpen] = useState(null)
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => {
    return api('/gestor/reports').then(setList).catch((e) => setMsg({ type: 'error', text: e.message }))
  }, [])
  useEffect(() => { load() }, [load])
  useLiveRefresh(load, { interval: 6000, enabled: !open && !busy })

  const view = (id) => api(`/gestor/reports/${id}`).then(setOpen).catch((e) => setMsg({ type: 'error', text: e.message }))

  const generate = async () => {
    setBusy(true)
    setMsg(null)
    try {
      const { id } = await api('/gestor/reports/generate', { method: 'POST', body: {} })
      load()
      await view(id)
    } catch (e) {
      setMsg({ type: 'error', text: e.message })
    } finally {
      setBusy(false)
    }
  }

  if (open) return <ReportDetail report={open} onClose={() => { setOpen(null); load() }} />
  if (!list) return <p className="note">Cargando…</p>

  return (
    <>
      <div className="head-row">
        <p className="hint" style={{ margin: 0 }}>El sistema genera un reporte automático cada 3 días. También puedes generarlo ahora.</p>
        <button className="btn" disabled={busy} onClick={generate}>{busy ? 'Generando…' : 'Generar reporte ahora'}</button>
      </div>
      {msg && <p className="error">{msg.text}</p>}

      {list.length === 0 ? (
        <p className="empty">Todavía no hay reportes.</p>
      ) : (
        <div className="table-wrap">
          <table>
            <thead><tr><th>Periodo</th><th>Generado</th><th>Cotizaciones</th><th>Conversiones</th><th>Extras</th><th>Alertas</th><th /></tr></thead>
            <tbody>
              {list.map((r) => (
                <tr key={r.id}>
                  <td>{formatDay(r.period_start)} – {formatDay(r.period_end)}</td>
                  <td>{formatDate(r.generated_at)}</td>
                  <td>{r.quotes}</td><td>{r.conversions}</td><td>{r.extras}</td>
                  <td>{r.anomalies > 0 ? <span className="chip s-requiere_informacion">{r.anomalies}</span> : 0}</td>
                  <td><button className="btn ghost small" onClick={() => view(r.id)}>Ver</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </>
  )
}
