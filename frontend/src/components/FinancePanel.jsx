import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { formatMoney } from '../utils'
import '../quotes.css'

const TYPE = { anticipo: 'Anticipo', final: 'Pago final' }
const HAS_FINANCES = ['cotizado', 'anticipo_recibido', 'en_desarrollo', 'pendiente_pago', 'pagado', 'entregado']
const today = () => {
  const d = new Date()
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

// RN20: costo total, anticipos, facturado y saldo. El cliente realiza anticipo y pago final.
export default function FinancePanel({ project, isGestor, version, onChange }) {
  const [info, setInfo] = useState(null)
  const [form, setForm] = useState({ amount: '', paid_at: today(), invoice_info: '' })
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)
  const shouldLoad = HAS_FINANCES.includes(project.status)

  const load = useCallback(() => {
    if (!shouldLoad) return
    api(`/projects/${project.id}/finances`).then(setInfo).catch(() => {})
  }, [project.id, shouldLoad])

  useEffect(() => { load() }, [load, version])

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setMsg(null)
    try {
      await api(`/projects/${project.id}/payments`, { method: 'POST', body: form })
      setMsg({ type: 'ok', text: info.payment_type === 'anticipo' ? 'Anticipo registrado correctamente.' : 'Pago final registrado correctamente.' })
      setForm({ amount: '', paid_at: today(), invoice_info: '' })
      onChange()
    } catch (err) {
      setMsg({ type: 'error', text: Object.values(err.errors ?? {})[0]?.[0] ?? err.message })
    } finally {
      setBusy(false)
    }
  }

  if (!info) return shouldLoad ? <p className="note">Cargando costos y pagos…</p> : null
  if (!info.summary) return <p className="empty">Todavía no hay una cotización vigente para calcular costos.</p>

  const s = info.summary
  const cur = s.currency
  const set = (f) => (e) => setForm({ ...form, [f]: e.target.value })
  const settled = Number(s.balance) <= 0
  const canPayNow = Boolean(info.can_pay && info.payment_type)

  return (
    <>
      <div className="kpi-grid">
        <div className="kpi-card">
          <span>Total del proyecto</span>
          <strong>{formatMoney(s.total, cur)}</strong>
          {Number(s.dev_extras_total) > 0 && (
            <small className="hint">Incluye {formatMoney(s.dev_extras_total, cur)} de extras</small>
          )}
        </div>
        <div className="kpi-card">
          <span>Anticipos</span>
          <strong>{formatMoney(s.anticipos, cur)}</strong>
          {Number(s.final_payments) > 0 && (
            <small className="hint">Pagos finales: {formatMoney(s.final_payments, cur)}</small>
          )}
        </div>
        <div className="kpi-card">
          <span>Facturado</span>
          <strong>{formatMoney(s.invoiced, cur)}</strong>
        </div>
        <div className={`kpi-card ${settled ? 'ok' : 'warn'}`}>
          <span>Por cobrar</span>
          <strong>{formatMoney(s.balance, cur)}</strong>
        </div>
      </div>

      {s.quote_status === 'vigente' && (
        <p className="hint" style={{ margin: 0 }}>El total es el de la cotización vigente; todavía no ha sido aceptada.</p>
      )}

      {isGestor && !canPayNow && info.pending_payment_type && (
        <p className="banner" style={{ margin: 0 }}>
          Esperando que el cliente realice el <strong>{info.pending_payment_type === 'anticipo' ? 'anticipo inicial' : 'pago final'}</strong> desde su cuenta.
        </p>
      )}

      {info.payments.length > 0 && (
        <div className="table-wrap">
          <table>
            <thead><tr><th>Fecha</th><th>Tipo</th><th className="right">Monto</th><th>Tasa</th><th>Facturación</th><th>Registró</th></tr></thead>
            <tbody>
              {info.payments.map((p) => (
                <tr key={p.id}>
                  <td>{p.paid_at}</td>
                  <td>{TYPE[p.type]}</td>
                  <td className="right">{formatMoney(p.amount, cur)}</td>
                  <td>{Number(p.exchange_rate)}</td>
                  <td>{p.invoice_info || '—'}</td>
                  <td>{p.registered_by}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {canPayNow && (
        <form className="card form" style={{ maxWidth: 'none', margin: 0 }} noValidate onSubmit={submit}>
          <h3 style={{ margin: 0 }}>
            {isGestor
              ? `Registrar ${info.payment_type === 'anticipo' ? 'anticipo' : 'pago final'} (cliente asistido)`
              : `Realizar ${info.payment_type === 'anticipo' ? 'anticipo inicial' : 'pago final'}`}
          </h3>
          {info.paying_for_client && (
            <p className="hint">Este cliente no tiene cuenta propia (alta asistida): puedes registrar su pago a su nombre.</p>
          )}
          {info.payment_type === 'anticipo' && (
            <p className="hint">La cotización fue aceptada. El anticipo debe ser menor al total ({formatMoney(s.total, cur)}) para iniciar el desarrollo.</p>
          )}
          {info.payment_type === 'final' && (
            <div className="inline-form">
              <p className="hint" style={{ margin: 0 }}>Saldo pendiente por liquidar: {formatMoney(s.balance, cur)}.</p>
              <button type="button" className="btn ghost small" onClick={() => setForm({ ...form, amount: s.balance })}>
                Usar saldo completo
              </button>
            </div>
          )}
          {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

          <div className="grid2">
            <label>Monto ({cur.code})
              <input type="number" step="0.01" value={form.amount} onChange={set('amount')} />
            </label>
            <label>Fecha del pago
              <input type="date" value={form.paid_at} onChange={set('paid_at')} />
            </label>
          </div>
          <label>Datos de facturación o comprobante (opcional)
            <textarea value={form.invoice_info} onChange={set('invoice_info')} placeholder="Folio, referencia de transferencia, RFC…" />
          </label>
          <div>
            <button className="btn" disabled={busy}>
              {busy ? 'Procesando pago…' : info.payment_type === 'anticipo' ? 'Confirmar anticipo' : 'Confirmar pago final'}
            </button>
          </div>
        </form>
      )}
      {!canPayNow && msg && <p className={msg.type === 'ok' ? 'ok' : 'error'}>{msg.text}</p>}
    </>
  )
}
