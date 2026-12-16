import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { clearCatalogsCache } from '../hooks/useCatalogs'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import { formatDate } from '../utils'
import '../quotes.css'

function inverseLabel(code, rate) {
  const n = Number(rate)
  if (!n || code === 'MXN') return 'Base (1 MXN)'
  const inv = 1 / n
  const digits = inv >= 100 ? 2 : inv >= 1 ? 2 : 4
  return `1 ${code} ≈ ${inv.toLocaleString('es-MX', { minimumFractionDigits: digits, maximumFractionDigits: digits })} MXN`
}

// RN24/RN25/RN26: tasa configurable por el gestor, con historial que no se sobrescribe.
export default function ExchangeRatesPanel() {
  const [data, setData] = useState(null)
  const [form, setForm] = useState({ currency_id: '', rate: '' })
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => api('/gestor/exchange-rates').then(setData).catch(() => {}), [])
  useEffect(() => { load() }, [load])
  useLiveRefresh(load, { interval: 6000, enabled: !busy })

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setMsg(null)
    try {
      await api('/gestor/exchange-rates', { method: 'POST', body: { currency_id: Number(form.currency_id), rate: form.rate } })
      setMsg({ type: 'ok', text: 'Tasa actualizada.' })
      setForm({ currency_id: '', rate: '' })
      clearCatalogsCache()
      load()
    } catch (err) {
      setMsg({ type: 'error', text: Object.values(err.errors ?? {})[0]?.[0] ?? err.message })
    } finally {
      setBusy(false)
    }
  }

  if (!data) return <p className="note">Cargando…</p>

  const selectedCurrency = data.current.find((c) => String(c.id) === String(form.currency_id))

  return (
    <div className="two-col">
      <form className="card form" onSubmit={submit}>
        <h2>Configurar tasa</h2>
        <p className="hint">
          La tasa indica cuántas unidades de la divisa equivalen a 1 MXN. Las cotizaciones y pagos ya
          registrados conservan su tasa histórica (RN26).
        </p>
        {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}
        <label>Divisa
          <select required value={form.currency_id} onChange={(e) => setForm({ ...form, currency_id: e.target.value })}>
            <option value="">Elige una divisa</option>
            {data.current.map((c) => (
              <option key={c.id} value={c.id}>
                {c.code} · {c.name}{c.country ? ` (${c.country})` : ''}
              </option>
            ))}
          </select>
        </label>
        <label>Tasa (por 1 MXN)
          <input type="number" min="0" step="0.000001" required value={form.rate} onChange={(e) => setForm({ ...form, rate: e.target.value })} />
          {selectedCurrency && Number(form.rate) > 0 && (
            <span className="hint">{inverseLabel(selectedCurrency.code, form.rate)}</span>
          )}
        </label>
        <button className="btn" disabled={busy}>{busy ? 'Guardando…' : 'Guardar tasa'}</button>
      </form>

      <div>
        <h2>Tasas actuales ({data.current.length} divisas)</h2>
        <div className="table-wrap">
          <table>
            <thead><tr><th>Divisa</th><th>País</th><th>1 MXN =</th><th>Equivalencia</th><th>Actualizada</th><th /></tr></thead>
            <tbody>
              {data.current.map((c) => (
                <tr key={c.id}>
                  <td><strong>{c.code}</strong> · {c.name}</td>
                  <td>{c.country ?? '—'}</td>
                  <td>{c.rate ? `${Number(c.rate)} ${c.code}` : <em>Sin tasa</em>}</td>
                  <td><small className="muted-note">{c.rate ? inverseLabel(c.code, c.rate) : '—'}</small></td>
                  <td>{c.updated_at ? formatDate(c.updated_at) : '—'}</td>
                  <td className="right">
                    {c.code !== 'MXN' && (
                      <button
                        type="button"
                        className="btn ghost small"
                        onClick={() => setForm({ currency_id: String(c.id), rate: c.rate ? String(Number(c.rate)) : '' })}
                      >
                        Editar
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {data.history.length > 0 && (
          <>
            <h2>Historial</h2>
            <div className="table-wrap">
              <table>
                <thead><tr><th>Fecha</th><th>Divisa</th><th>Tasa</th><th>Configuró</th></tr></thead>
                <tbody>
                  {data.history.map((h) => (
                    <tr key={h.id}>
                      <td>{formatDate(h.created_at)}</td>
                      <td>{h.code}</td>
                      <td>{Number(h.rate)}</td>
                      <td>{h.set_by}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
      </div>
    </div>
  )
}
