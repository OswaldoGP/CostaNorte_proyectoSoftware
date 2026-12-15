import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { formatMoney } from '../utils'
import '../quotes.css'

const TYPE = { anticipo: 'Anticipo', final: 'Pago final' }
const today = () => new Date().toISOString().slice(0, 10)

// RN20: costo total, anticipos, facturado y saldo. RN22: el cliente solo consulta.
export default function FinancePanel({ project, isGestor, version, onChange }) {
  const [info, setInfo] = useState(null)
  const [form, setForm] = useState({ amount: '', paid_at: today(), invoice_info: '' })
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => {
    api(`/projects/${project.id}/finances`).then(setInfo).catch(() => {})
  }, [project.id])

  useEffect(() => { load() }, [load, version])

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setMsg(null)
    try {
      await api(`/gestor/projects/${project.id}/payments`, { method: 'POST', body: form })
      setMsg({ type: 'ok', text: info.payment_type === 'anticipo' ? 'Anticipo registrado.' : 'Pago registrado.' })
      setForm({ amount: '', paid_at: today(), invoice_info: '' })
      onChange()
    } catch (err) {
      setMsg({ type: 'error', text: Object.values(err.errors ?? {})[0]?.[0] ?? err.message })
    } finally {
      setBusy(false)
    }
  }

  if (!info?.summary) return null
  const s = info.summary
  const cur = s.currency
  const set = (f) => (e) => setForm({ ...form, [f]: e.target.value })

  return (
    <>
      <h2>Costos y pagos</h2>
      <div className="card">
        <dl className="facts breakdown">
          <dt>Total del proyecto</dt><dd>{formatMoney(s.total, cur)}</dd>
          {Number(s.dev_extras_total) > 0 && <><dt>Incluye extras de desarrollo</dt><dd>{formatMoney(s.dev_extras_total, cur)}</dd></>}
          <dt>Anticipos</dt><dd>{formatMoney(s.anticipos, cur)}</dd>
          <dt>Pagos finales</dt><dd>{formatMoney(s.final_payments, cur)}</dd>
          <dt>Facturado</dt><dd>{formatMoney(s.invoiced, cur)}</dd>
          <dt className="total">Por cobrar</dt><dd className="total">{formatMoney(s.balance, cur)}</dd>
        </dl>
        {s.quote_status === 'vigente' && <p className="hint" style={{ marginTop: '.75rem' }}>El total es el de la cotización vigente; todavía no ha sido aceptada.</p>}
      </div>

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

      {isGestor && info.payment_type && (
        <form className="card form" style={{ maxWidth: 'none', margin: 0 }} onSubmit={submit}>
          <h3 style={{ margin: 0 }}>Registrar {info.payment_type === 'anticipo' ? 'anticipo' : 'pago final'}</h3>
          {info.payment_type === 'anticipo' && (
            <p className="hint">El cliente ya aceptó la cotización. El anticipo debe ser menor al total ({formatMoney(s.total, cur)}).</p>
          )}
          {info.payment_type === 'final' && <p className="hint">Saldo pendiente: {formatMoney(s.balance, cur)}.</p>}
          {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

          <div className="grid2">
            <label>Monto ({cur.code})
              <input type="number" min="0" step="0.01" required value={form.amount} onChange={set('amount')} />
            </label>
            <label>Fecha del pago
              <input type="date" required max={today()} value={form.paid_at} onChange={set('paid_at')} />
            </label>
          </div>
          <label>Datos de facturación (opcional)
            <textarea value={form.invoice_info} onChange={set('invoice_info')} placeholder="Folio, RFC, referencia…" />
          </label>
          <button className="btn" disabled={busy}>{busy ? 'Guardando…' : 'Registrar pago'}</button>
        </form>
      )}
      {isGestor && !info.payment_type && msg && <p className={msg.type === 'ok' ? 'ok' : 'error'}>{msg.text}</p>}
    </>
  )
}
