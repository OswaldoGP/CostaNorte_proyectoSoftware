import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'
import { formatMoney } from '../utils'
import PublishCard from './PublishCard'
import '../development.css'

const SHOWN = ['anticipo_recibido', 'en_desarrollo', 'pendiente_pago', 'pagado', 'entregado']
const STAGE_STATUS = { pendiente: 'Pendiente', en_progreso: 'En progreso', completada: 'Completada' }
const TEMPLATE = ['Análisis y diseño', 'Desarrollo del backend', 'Desarrollo del frontend', 'Pruebas', 'Despliegue']
const MXN = { symbol: '$', code: 'MXN' }
const blankStage = () => ({ name: '', responsible: '', due_date: '' })
const cleanStage = (s) => ({ name: s.name.trim(), responsible: s.responsible || null, due_date: s.due_date || null })

function Bar({ value }) {
  return (
    <div className="bar" role="progressbar" aria-valuenow={value} aria-valuemin={0} aria-valuemax={100}>
      <span style={{ width: `${value}%` }} />
    </div>
  )
}

// RN21: solo el gestor actualiza cada etapa.
function StageEditor({ stage, busy, onSave }) {
  const [f, setF] = useState({
    status: stage.status,
    progress: stage.progress > 0 && stage.progress < 100 ? stage.progress : 50,
    note: stage.note ?? '',
    responsible: stage.responsible ?? '',
    due_date: stage.due_date ?? '',
  })
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })

  const submit = (e) => {
    e.preventDefault()
    const body = {
      status: f.status, note: f.note || null, responsible: f.responsible || null, due_date: f.due_date || null,
    }
    if (f.status === 'en_progreso') body.progress = Number(f.progress)
    onSave(stage.id, body)
  }

  return (
    <form className="stage-edit" onSubmit={submit}>
      <label>Estado
        <select value={f.status} onChange={set('status')}>
          {Object.entries(STAGE_STATUS).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
        </select>
      </label>
      <label>Avance %
        <input type="number" min="1" max="99" disabled={f.status !== 'en_progreso'} value={f.progress} onChange={set('progress')} />
      </label>
      <label>Nota
        <input value={f.note} onChange={set('note')} placeholder="Opcional" />
      </label>
      <label>Responsable
        <input value={f.responsible} onChange={set('responsible')} />
      </label>
      <label>Fecha estimada
        <input type="date" value={f.due_date} onChange={set('due_date')} />
      </label>
      <div style={{ alignSelf: 'end' }}><button className="btn ghost small" disabled={busy}>Guardar</button></div>
    </form>
  )
}

export default function DevelopmentPanel({ project, isGestor, version, onChange }) {
  const [info, setInfo] = useState(null)
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)
  const [plan, setPlan] = useState([blankStage()])
  const [newStage, setNewStage] = useState(blankStage())
  const [extra, setExtra] = useState({ percent: '', justification: '' })
  const [notes, setNotes] = useState('')
  const [deliver, setDeliver] = useState({ preview_url: '', note: '' })
  const [previewUrl, setPreviewUrl] = useState('')

  const load = useCallback(() => {
    api(`/projects/${project.id}/development`).then(setInfo).catch(() => {})
  }, [project.id])

  useEffect(() => { load() }, [load, version])

  if (!SHOWN.includes(project.status)) return null

  const call = async (fn, okText, after) => {
    setBusy(true)
    setMsg(null)
    try {
      const r = await fn()
      setMsg({ type: 'ok', text: r?.message ?? okText })
      after?.()
      onChange()
    } catch (e) {
      setMsg({ type: 'error', text: Object.values(e.errors ?? {})[0]?.[0] ?? e.message })
    } finally {
      setBusy(false)
    }
  }

  const base = `/gestor/projects/${project.id}`
  const setPlanRow = (i, k) => (e) => setPlan(plan.map((s, idx) => (idx === i ? { ...s, [k]: e.target.value } : s)))

  const savePlan = (e) => {
    e.preventDefault()
    const stages = plan.filter((s) => s.name.trim()).map(cleanStage)
    call(() => api(`${base}/stages`, { method: 'POST', body: { stages } }), 'Etapas organizadas. El proyecto está en desarrollo.')
  }

  if (!info) return <p className="note">Cargando desarrollo…</p>

  const hasStages = info.stages.length > 0

  return (
    <>
      <h2>Desarrollo</h2>
      {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

      {!hasStages && !info.can_plan && (
        <p className="empty">El gestor organizará las etapas del desarrollo.</p>
      )}

      {info.can_plan && (
        <form className="card form" style={{ maxWidth: 'none', margin: 0 }} onSubmit={savePlan}>
          <h3 style={{ margin: 0 }}>Organizar etapas</h3>
          <p className="hint">Se recibió el anticipo. Define las etapas, responsables y fechas estimadas; al guardar, el proyecto pasa a «En desarrollo».</p>
          {plan.map((s, i) => (
            <div className="plan-row" key={i}>
              <label>Etapa<input value={s.name} onChange={setPlanRow(i, 'name')} /></label>
              <label>Responsable<input value={s.responsible} onChange={setPlanRow(i, 'responsible')} /></label>
              <label>Fecha estimada<input type="date" value={s.due_date} onChange={setPlanRow(i, 'due_date')} /></label>
              <button type="button" className="btn ghost small" onClick={() => setPlan(plan.filter((_, idx) => idx !== i))} disabled={plan.length === 1}>Quitar</button>
            </div>
          ))}
          <div className="inline-form">
            <button type="button" className="btn ghost small" onClick={() => setPlan([...plan, blankStage()])}>Agregar etapa</button>
            <button type="button" className="btn ghost small" onClick={() => setPlan(TEMPLATE.map((name) => ({ ...blankStage(), name })))}>Usar etapas sugeridas</button>
          </div>
          <div><button className="btn" disabled={busy || !plan.some((s) => s.name.trim())}>Guardar plan e iniciar desarrollo</button></div>
        </form>
      )}

      {hasStages && (
        <>
          <div className="card overall">
            <strong>Avance general: {info.progress}%</strong>
            <Bar value={info.progress} />
          </div>

          <ul className="stages">
            {info.stages.map((s) => (
              <li className="stage card" key={`${s.id}-${s.status}-${s.progress}-${s.note}-${s.responsible}-${s.due_date}`}>
                <div className="stage-head">
                  <strong>{s.name}</strong>
                  <span className={`chip st-${s.status}`}>{STAGE_STATUS[s.status]} · {s.progress}%</span>
                </div>
                <Bar value={s.progress} />
                <div className="stage-meta">
                  {s.responsible && <span>Responsable: {s.responsible}</span>}
                  {s.due_date && <span>Fecha estimada: {s.due_date}</span>}
                  {s.note && <span>{s.note}</span>}
                </div>
                {info.can_manage && <StageEditor stage={s} busy={busy} onSave={(id, body) =>
                  call(() => api(`${base}/stages/${id}`, { method: 'PATCH', body }), 'Etapa actualizada.')} />}
              </li>
            ))}
          </ul>
        </>
      )}

      {info.can_manage && (
        <form className="card form" style={{ maxWidth: 'none', margin: 0 }} onSubmit={(e) => {
          e.preventDefault()
          call(() => api(`${base}/stages`, { method: 'POST', body: { stages: [cleanStage(newStage)] } }), 'Etapa agregada.', () => setNewStage(blankStage()))
        }}>
          <h3 style={{ margin: 0 }}>Agregar etapa</h3>
          <div className="plan-row">
            <label>Etapa<input value={newStage.name} onChange={(e) => setNewStage({ ...newStage, name: e.target.value })} /></label>
            <label>Responsable<input value={newStage.responsible} onChange={(e) => setNewStage({ ...newStage, responsible: e.target.value })} /></label>
            <label>Fecha estimada<input type="date" value={newStage.due_date} onChange={(e) => setNewStage({ ...newStage, due_date: e.target.value })} /></label>
            <button className="btn ghost small" disabled={busy || !newStage.name.trim()}>Agregar</button>
          </div>
        </form>
      )}

      {(info.extras.length > 0 || info.can_manage) && (
        <div className="card">
          <h3 style={{ marginTop: 0 }}>Costos extra durante el desarrollo</h3>
          {info.extras.length === 0 ? (
            <p className="empty" style={{ margin: 0 }}>Todavía no hay extras.</p>
          ) : (
            <ul className="extras-list">
              {info.extras.map((x) => (
                <li key={x.id}>
                  Extra de {Number(x.percent)}% ({formatMoney(x.amount, MXN)} antes de tasa e IVA)
                  <small>{x.justification}</small>
                </li>
              ))}
            </ul>
          )}

          {info.can_manage && (
            <form className="form" style={{ maxWidth: 'none', margin: '1rem 0 0' }} onSubmit={(e) => {
              e.preventDefault()
              call(() => api(`${base}/extras`, { method: 'POST', body: extra }), 'Extra agregado.', () => setExtra({ percent: '', justification: '' }))
            }}>
              <div className="extra-row">
                <label>% extra
                  <input type="number" min="0" max="100" step="0.01" required value={extra.percent} onChange={(e) => setExtra({ ...extra, percent: e.target.value })} />
                </label>
                <label>Justificación
                  <input required value={extra.justification} onChange={(e) => setExtra({ ...extra, justification: e.target.value })} placeholder="¿Qué trabajo no previsto surgió?" />
                </label>
                <button className="btn ghost small" style={{ marginTop: '1.7rem' }} disabled={busy}>Agregar extra</button>
              </div>
              <p className="hint">El porcentaje se calcula sobre el precio base de la cotización aceptada y se suma al total (con tasa e IVA).</p>
            </form>
          )}
        </div>
      )}

      {info.can_manage && (
        <div className="card form" style={{ maxWidth: 'none', margin: 0 }}>
          <h3 style={{ margin: 0 }}>Revisión de calidad y pago final</h3>
          {!info.all_done ? (
            <p className="hint">Completa todas las etapas para hacer la revisión y solicitar el pago final.</p>
          ) : (
            <>
              <label>Notas u observaciones
                <textarea value={notes} onChange={(e) => setNotes(e.target.value)} placeholder="Obligatorio si hay observaciones" />
              </label>
              <div className="inline-form">
                <button className="btn" disabled={busy}
                  onClick={() => call(() => api(`${base}/quality-review`, { method: 'POST', body: { passed: true, notes } }), 'Revisión aprobada.', () => setNotes(''))}>
                  Cumple criterios: solicitar pago final
                </button>
                <button className="btn ghost" disabled={busy || !notes.trim()}
                  onClick={() => call(() => api(`${base}/quality-review`, { method: 'POST', body: { passed: false, notes } }), 'Observaciones registradas.', () => setNotes(''))}>
                  Registrar observaciones
                </button>
              </div>
              <p className="hint">Con observaciones puedes reabrir una etapa y seguir trabajando.</p>
            </>
          )}
        </div>
      )}

      {info.can_deliver && (
        <form className="card form" style={{ maxWidth: 'none', margin: 0 }} onSubmit={(e) => {
          e.preventDefault()
          call(() => api(`${base}/deliver`, { method: 'POST', body: { preview_url: deliver.preview_url || null, note: deliver.note || null } }), 'Proyecto entregado.')
        }}>
          <h3 style={{ margin: 0 }}>Entregar proyecto</h3>
          <p className="hint">El pago está completo. Puedes registrar desde ya la dirección https de una previsualización funcional (para la vitrina pública).</p>
          <label>Previsualización (https, opcional)
            <input type="url" placeholder="https://demo.ejemplo.com" value={deliver.preview_url} onChange={(e) => setDeliver({ ...deliver, preview_url: e.target.value })} />
          </label>
          <label>Información de entrega (opcional)
            <textarea value={deliver.note} onChange={(e) => setDeliver({ ...deliver, note: e.target.value })} placeholder="Accesos, documentación, enlaces…" />
          </label>
          <div><button className="btn" disabled={busy}>Entregar proyecto</button></div>
        </form>
      )}

      {project.status === 'entregado' && (
        <>
          {info.can_set_preview && (
            <form className="card form" style={{ maxWidth: 'none', margin: 0 }} onSubmit={(e) => {
              e.preventDefault()
              call(() => api(`${base}/preview`, { method: 'PATCH', body: { preview_url: previewUrl } }), 'Previsualización guardada.', () => setPreviewUrl(''))
            }}>
              <h3 style={{ margin: 0 }}>Previsualización para la vitrina</h3>
              <p className="hint">{info.delivery.preview_url ? `Actual: ${info.delivery.preview_url}` : 'Todavía no hay previsualización registrada.'}</p>
              <label>Dirección (https)
                <input type="url" required value={previewUrl} onChange={(e) => setPreviewUrl(e.target.value)} placeholder="https://demo.ejemplo.com" />
              </label>
              <div><button className="btn ghost" disabled={busy}>Guardar previsualización</button></div>
            </form>
          )}

          {info.delivery.can_publish && (
            <PublishCard key={`${info.delivery.is_public}-${info.delivery.preview_url}`} projectId={project.id} delivery={info.delivery} onChange={onChange} />
          )}
          {isGestor && (
            <p className="muted-note">Vitrina pública: {info.delivery.is_public ? 'publicado por el cliente.' : 'el cliente aún no lo ha publicado.'}</p>
          )}
        </>
      )}
    </>
  )
}
