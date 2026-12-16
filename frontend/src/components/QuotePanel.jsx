import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { formatDate, formatMoney } from '../utils'
import Breakdown from './Breakdown'
import '../quotes.css'

const QUOTE_STATUS = { vigente: 'Vigente', aceptada: 'Aceptada', rechazada: 'Rechazada', reemplazada: 'Reemplazada' }
const WAITING = {
  solicitado: 'Todavía no hay cotización. El gestor revisará tu solicitud.',
  requiere_informacion: 'La cotización llegará cuando el gestor reciba la información que pidió.',
  cotizado: 'El gestor está preparando una nueva cotización.',
}

export default function QuotePanel({ project, isGestor, version, onChange }) {
  const [info, setInfo] = useState(null)
  const [error, setError] = useState('')
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)
  const [base, setBase] = useState('')
  const [reason, setReason] = useState('')
  const [extras, setExtras] = useState([])
  const [preview, setPreview] = useState(null)
  const [showReject, setShowReject] = useState(false)
  const [rejectReason, setRejectReason] = useState('')

  const load = useCallback(() => {
    api(`/projects/${project.id}/quotes`).then(setInfo).catch((e) => setError(e.message))
  }, [project.id])

  useEffect(() => { load() }, [load, version])

  const run = async (fn, okText, after) => {
    setBusy(true)
    setMsg(null)
    try {
      await fn()
      setMsg({ type: 'ok', text: okText })
      after?.()
      onChange()
    } catch (e) {
      const first = Object.values(e.errors ?? {})[0]?.[0]
      setMsg({ type: 'error', text: first ?? e.message })
    } finally {
      setBusy(false)
    }
  }

  const body = () => ({
    base_price: base,
    extras: extras.map((x) => ({ percent: x.percent, justification: x.justification })),
    reason,
  })

  const calculate = async () => {
    setBusy(true)
    setMsg(null)
    try {
      setPreview(await api(`/gestor/projects/${project.id}/quotes/preview`, { method: 'POST', body: body() }))
    } catch (e) {
      const first = Object.values(e.errors ?? {})[0]?.[0]
      setMsg({ type: 'error', text: first ?? e.message })
    } finally {
      setBusy(false)
    }
  }

  const save = () => run(
    () => api(`/gestor/projects/${project.id}/quotes`, { method: 'POST', body: body() }),
    'Cotización registrada.',
    () => { setBase(''); setReason(''); setExtras([]); setPreview(null) },
  )

  const respond = (quote, action) => run(
    () => api(`/projects/${project.id}/quotes/${quote.id}/${action}`, {
      method: 'POST',
      body: action === 'reject' ? { reason: rejectReason } : undefined,
    }),
    action === 'accept' ? 'Cotización aceptada.' : 'Cotización rechazada.',
    () => { setShowReject(false); setRejectReason('') },
  )

  const closeRejected = () => {
    if (!window.confirm('¿Cerrar el proyecto como rechazado? Ya no podrá cotizarse.')) return
    run(() => api(`/gestor/projects/${project.id}/close-rejected`, { method: 'POST', body: {} }), 'Proyecto cerrado como rechazado.')
  }

  const setExtra = (i, field) => (e) => {
    setPreview(null)
    setExtras(extras.map((x, idx) => (idx === i ? { ...x, [field]: e.target.value } : x)))
  }

  if (error) return <p className="error">{error}</p>
  if (!info) return <p className="note">Cargando cotización…</p>

  const active = info.quotes.find((q) => q.id === info.current_id)
  // Si la ultima cotizacion fue rechazada, se muestra como tal en lugar de esconderla en el historial
  const current = active ?? (info.quotes[0]?.status === 'rechazada' ? info.quotes[0] : null)
  const history = info.quotes.filter((q) => q.id !== current?.id)

  return (
    <>
      <h2>Cotización</h2>
      {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

      {current ? (
        <div className="card">
          <h3 style={{ marginTop: 0 }}>
            Versión {current.version} <span className={`chip s-${current.status === 'aceptada' ? 'pagado' : current.status === 'rechazada' ? 'rechazado' : 'cotizado'}`}>{QUOTE_STATUS[current.status]}</span>
          </h3>
          {current.reason && (
            <p className="banner" style={{ margin: '0 0 1rem' }}><strong>Motivo del cambio:</strong> {current.reason}</p>
          )}
          <Breakdown data={current} currency={current.currency} />

          {current.extras.length > 0 && (
            <ul className="extras-list">
              {current.extras.map((x) => (
                <li key={x.id}>
                  Extra de {Number(x.percent)}% ({formatMoney(x.amount, { symbol: '$', code: 'MXN' })})
                  <small>{x.justification}</small>
                </li>
              ))}
            </ul>
          )}

          {info.can_respond && (
            <>
              {info.responding_for_client && (
                <p className="muted-note" style={{ marginTop: '1rem' }}>
                  Este cliente no tiene cuenta: registrarás su respuesta a su nombre y quedará en auditoría.
                </p>
              )}
              <div className="quote-actions">
                <button className="btn" disabled={busy} onClick={() => respond(current, 'accept')}>Aceptar cotización</button>
                <button className="btn ghost" disabled={busy} onClick={() => setShowReject(!showReject)}>Rechazar</button>
              </div>
              {showReject && (
                <div className="quote-actions">
                  <input className="search" style={{ margin: 0 }} placeholder="Motivo (opcional)" value={rejectReason}
                    onChange={(e) => setRejectReason(e.target.value)} aria-label="Motivo del rechazo" />
                  <button className="btn danger" disabled={busy} onClick={() => respond(current, 'reject')}>Confirmar rechazo</button>
                </div>
              )}
            </>
          )}
        </div>
      ) : (
        !info.can_quote && <p className="empty">{WAITING[project.status] ?? 'No hay cotización vigente.'}</p>
      )}

      {info.can_close && (
        <div className="card">
          <p style={{ marginTop: 0 }}>El cliente rechazó la cotización. Puedes hacer una nueva o cerrar el proyecto.</p>
          <button className="btn danger" disabled={busy} onClick={closeRejected}>Cerrar proyecto como rechazado</button>
        </div>
      )}

      {isGestor && info.can_quote && (
        <div className="card form" style={{ maxWidth: 'none', margin: 0 }}>
          <h3 style={{ margin: 0 }}>{info.quotes.length ? 'Nueva cotización' : 'Cotizar proyecto'}</h3>
          <p className="hint">El precio base y los extras van en MXN; se convierten a {project.currency.code} con la tasa vigente y se suma el IVA de 16%.</p>

          <label>Precio base (MXN)
            <input type="number" step="0.01" value={base} onChange={(e) => { setBase(e.target.value); setPreview(null) }} />
          </label>

          {extras.map((x, i) => (
            <div className="extra-row" key={i}>
              <label>% extra
                <input type="number" step="0.01" value={x.percent} onChange={setExtra(i, 'percent')} />
              </label>
              <label>Justificación
                <input value={x.justification} onChange={setExtra(i, 'justification')} placeholder="¿Por qué se agrega este extra?" />
              </label>
              <button type="button" className="btn ghost small" style={{ marginTop: '1.7rem' }}
                onClick={() => { setPreview(null); setExtras(extras.filter((_, idx) => idx !== i)) }}>Quitar</button>
            </div>
          ))}
          <div>
            <button type="button" className="btn ghost small" onClick={() => { setPreview(null); setExtras([...extras, { percent: '', justification: '' }]) }}>
              Agregar extra
            </button>
          </div>

          {info.quotes.length > 0 && (
            <label>Motivo del cambio
              <textarea value={reason} onChange={(e) => setReason(e.target.value)} placeholder="Obligatorio al modificar una cotización" />
            </label>
          )}

          <div className="inline-form">
            <button type="button" className="btn ghost" disabled={busy || !base} onClick={calculate}>Calcular</button>
            <button type="button" className="btn" disabled={busy || !preview} onClick={save}>Registrar cotización oficial</button>
          </div>

          {preview && <Breakdown data={preview} currency={preview.currency} />}
        </div>
      )}

      {history.length > 0 && (
        <details className="card">
          <summary>Versiones anteriores ({history.length})</summary>
          <div className="table-wrap" style={{ marginTop: '.75rem' }}>
            <table>
              <thead><tr><th>Versión</th><th>Estado</th><th>Total</th><th>Fecha</th><th>Gestor</th><th>Motivo del cambio</th></tr></thead>
              <tbody>
                {history.map((q) => (
                  <tr key={q.id}>
                    <td>v{q.version}</td>
                    <td>{QUOTE_STATUS[q.status]}</td>
                    <td>{formatMoney(q.total, q.currency)}</td>
                    <td>{formatDate(q.created_at)}</td>
                    <td>{q.author}</td>
                    <td>{q.reason || '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </details>
      )}
    </>
  )
}
