import { useCallback, useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../api'
import FinancePanel from '../components/FinancePanel'
import PricesPanel from '../components/PricesPanel'
import QuotePanel from '../components/QuotePanel'
import { useAuth } from '../context/AuthContext'
import { useCatalogs } from '../hooks/useCatalogs'
import { STATUS, STATUS_FLOW, formatDate, formatMoney } from '../utils'
import '../projects.css'
import '../quotes.css'

const QUOTED = ['cotizado', 'anticipo_recibido', 'en_desarrollo', 'pendiente_pago', 'pagado', 'entregado']

export default function ProjectDetail() {
  const { id } = useParams()
  const { user } = useAuth()
  const isGestor = user.role === 'gestor'
  const catalogs = useCatalogs()

  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [note, setNote] = useState('')
  const [currencyId, setCurrencyId] = useState('')
  const [msg, setMsg] = useState({ type: '', text: '' })
  const [busy, setBusy] = useState(false)
  const [version, setVersion] = useState(0)

  const load = useCallback(() => {
    api(`/projects/${id}`)
      .then((d) => { setData(d); setCurrencyId(String(d.project.currency.id)) })
      .catch((e) => setError(e.status === 404 ? 'No encontramos este proyecto.' : e.message))
  }, [id])

  useEffect(() => { load() }, [load])

  // Recarga el proyecto y los paneles de cotizacion / pagos (el estado puede haber cambiado)
  const refresh = useCallback(() => { load(); setVersion((v) => v + 1) }, [load])

  const run = async (fn, okText) => {
    setBusy(true)
    setMsg({ type: '', text: '' })
    try {
      await fn()
      setMsg({ type: 'ok', text: okText })
      refresh()
    } catch (e) {
      const first = Object.values(e.errors ?? {})[0]?.[0]
      setMsg({ type: 'error', text: first ?? e.message })
    } finally {
      setBusy(false)
    }
  }

  const changeCurrency = (e) => {
    e.preventDefault()
    run(() => api(`/projects/${id}/currency`, { method: 'PATCH', body: { currency_id: Number(currencyId) } }), 'Divisa actualizada.')
  }

  const askInfo = (e) => {
    e.preventDefault()
    run(async () => {
      await api(`/gestor/projects/${id}/status`, { method: 'POST', body: { status: 'requiere_informacion', note } })
      setNote('')
    }, 'Se pidió más información al cliente.')
  }

  if (error) return <><p className="error">{error}</p><Link to={isGestor ? '/gestor' : '/panel'}>Volver</Link></>
  if (!data) return <p className="note">Cargando…</p>

  const { project: p, comments } = data
  const needsInfo = p.status === 'requiere_informacion'
  const rejected = p.status === 'rechazado'
  const flowStatus = needsInfo ? 'solicitado' : rejected ? 'cotizado' : p.status
  const idx = STATUS_FLOW.indexOf(flowStatus)

  return (
    <>
      <p><Link to={isGestor ? '/gestor' : '/panel'}>← Volver a proyectos</Link></p>

      <div className="head-row">
        <div>
          <h1>{p.name}</h1>
          <span className={`chip s-${p.status}`}>{STATUS[p.status]}</span>
        </div>
        {p.editable && <Link className="btn" to={`/proyectos/${p.id}/editar`}>Editar proyecto</Link>}
      </div>

      {needsInfo && (
        <p className="banner">
          {isGestor
            ? 'Esperando que el cliente complete la información solicitada.'
            : 'El gestor necesita más información. Revisa su mensaje y actualiza el proyecto.'}
        </p>
      )}
      {rejected && <p className="banner bad">La cotización fue rechazada y el proyecto está cerrado.</p>}

      <ol className={`flow${rejected ? ' muted' : ''}`} aria-label="Avance del proyecto">
        {STATUS_FLOW.map((s, i) => (
          <li key={s} className={i < idx ? 'done' : i === idx ? 'current' : ''}>{STATUS[s]}</li>
        ))}
      </ol>

      {msg.text && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

      <div className="detail">
        <div className="stack">
          <div className="card">
            <h2>Datos del proyecto</h2>
            <dl className="facts">
              <dt>Tipo</dt><dd>{p.software_type}</dd>
              <dt>País</dt><dd>{p.country}</dd>
              {isGestor && <><dt>Cliente</dt><dd>{p.owner?.name}</dd></>}
              <dt>Divisa</dt><dd>{p.currency.code}</dd>
              <dt>Estimado del cliente</dt><dd>{formatMoney(p.client_estimate, p.currency)}</dd>
              <dt>Contacto</dt><dd>{p.contact.name}<br />{p.contact.email}<br />{p.contact.phone}</dd>
              <dt>Solicitado</dt><dd>{formatDate(p.created_at)}</dd>
            </dl>
            <h2 style={{ marginTop: '1.25rem' }}>Necesidad</h2>
            <p style={{ whiteSpace: 'pre-wrap', margin: 0 }}>{p.description}</p>
          </div>

          {p.can_change_currency && catalogs && (
            <form className="card" onSubmit={changeCurrency}>
              <h2>Divisa del proyecto</h2>
              <div className="inline-form">
                <select value={currencyId} onChange={(e) => setCurrencyId(e.target.value)} aria-label="Divisa">
                  {catalogs.currencies.map((c) => <option key={c.id} value={c.id}>{c.code} · {c.name}</option>)}
                </select>
                <button className="btn ghost" disabled={busy || currencyId === String(p.currency.id)}>Cambiar divisa</button>
              </div>
              <p className="hint">
                Cada cambio queda registrado.
                {p.status === 'cotizado' && ' Si hay una cotización vigente, el gestor tendrá que actualizarla.'}
              </p>
            </form>
          )}
        </div>

        <div className="stack">
          <div className="card">
            <h2>Tecnologías</h2>
            <ul className="tech-list">
              {p.technologies.map((t) => (
                <li key={t.id}>
                  <strong>{t.name}</strong>
                  <em className="tag">{t.is_suggested ? 'Sugerida' : 'Elegida por el cliente'}</em>
                  {t.justification && <small>{t.justification}</small>}
                </li>
              ))}
            </ul>
          </div>

          {isGestor && p.status === 'solicitado' && (
            <form className="card form" style={{ margin: 0, maxWidth: 'none' }} onSubmit={askInfo}>
              <h2>¿Falta información?</h2>
              <label>Mensaje para el cliente
                <textarea required value={note} onChange={(e) => setNote(e.target.value)} />
              </label>
              <button className="btn ghost" disabled={busy}>Pedir más información</button>
            </form>
          )}

          <div className="card">
            <h2>Mensajes</h2>
            {comments.length === 0 ? (
              <p className="empty" style={{ margin: 0 }}>Todavía no hay mensajes.</p>
            ) : (
              <ul className="comments">
                {comments.map((c) => (
                  <li key={c.id}>
                    <small>{c.author} · {formatDate(c.created_at)}</small>
                    {c.body}
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      </div>

      {/* Parte 4: cotizacion, precios por pais y pagos */}
      {!needsInfo && p.status !== 'rechazado' && (
        <div className="panel">
          <QuotePanel project={p} isGestor={isGestor} version={version} onChange={refresh} />
          {QUOTED.includes(p.status) && <PricesPanel project={p} version={version} />}
          <FinancePanel project={p} isGestor={isGestor} version={version} onChange={refresh} />
        </div>
      )}
    </>
  )
}
