import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../api'
import CommentsCard from '../components/CommentsCard'
import DevelopmentPanel from '../components/DevelopmentPanel'
import FinancePanel from '../components/FinancePanel'
import PricesPanel from '../components/PricesPanel'
import QuotePanel from '../components/QuotePanel'
import TechWarningModal from '../components/TechWarningModal'
import { useAuth } from '../context/AuthContext'
import { useCatalogs } from '../hooks/useCatalogs'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import { analyzeTechnologies } from '../techConflicts'
import { STATUS, STATUS_FLOW, formatDate, formatMoney } from '../utils'
import '../projects.css'
import '../quotes.css'

const QUOTED = ['cotizado', 'anticipo_recibido', 'en_desarrollo', 'pendiente_pago', 'pagado', 'entregado']
const DEV_SHOWN = ['anticipo_recibido', 'en_desarrollo', 'pendiente_pago', 'pagado', 'entregado']

function getNextStep(p, isGestor) {
  if (p.status === 'requiere_informacion') {
    return isGestor
      ? { tone: 'warn', kicker: 'En espera', title: 'Esperando respuesta del cliente', desc: 'Cuando el cliente actualice la solicitud volverá a «Solicitado».' }
      : { tone: 'warn', kicker: 'Acción requerida', title: 'El gestor pidió más información', desc: 'Revisa los mensajes y actualiza los datos de tu solicitud.', link: `/proyectos/${p.id}/editar`, cta: 'Editar solicitud' }
  }
  if (p.status === 'rechazado') {
    return { tone: 'warn', kicker: 'Cerrado', title: 'Proyecto cerrado como rechazado', desc: 'La cotización fue rechazada y ya no admite cambios.' }
  }
  if (p.status === 'solicitado') {
    return isGestor
      ? { tone: '', kicker: 'Siguiente paso', title: 'Emitir cotización oficial', desc: 'Calcula el precio base, extras e IVA para enviar la propuesta al cliente.', tab: 'quote', cta: 'Ir a Cotización' }
      : { tone: '', kicker: 'En revisión', title: 'Tu solicitud está siendo revisada', desc: 'El gestor evaluará el alcance y te enviará la cotización oficial.' }
  }
  if (p.status === 'cotizado') {
    if (!p.can_change_currency) {
      return isGestor
        ? { tone: '', kicker: 'Cotización aceptada', title: 'Esperando anticipo inicial del cliente', desc: 'El cliente debe realizar el anticipo desde Costos y pagos para habilitar el desarrollo.', tab: 'finances', cta: 'Ver costos y pagos' }
        : { tone: 'warn', kicker: 'Acción requerida', title: 'Cotización aceptada — realiza tu anticipo inicial', desc: 'Registra tu anticipo en Costos y pagos para que el equipo inicie el desarrollo.', tab: 'finances', cta: 'Realizar anticipo' }
    }
    return isGestor
      ? { tone: '', kicker: 'En curso', title: 'Cotización enviada al cliente', desc: 'Puedes revisar el historial, recotizar si fue rechazada o responder por cliente asistido.', tab: 'quote', cta: 'Ver cotización' }
      : { tone: 'warn', kicker: 'Acción requerida', title: 'Tienes una cotización pendiente de respuesta', desc: 'Revisa el desglose y acepta o rechaza la propuesta.', tab: 'quote', cta: 'Revisar cotización' }
  }
  if (p.status === 'anticipo_recibido') {
    return isGestor
      ? { tone: '', kicker: 'Siguiente paso', title: 'Organizar etapas e iniciar desarrollo', desc: 'Define el plan de trabajo (puedes usar las etapas sugeridas) para pasar a «En desarrollo».', tab: 'development', cta: 'Organizar etapas' }
      : { tone: '', kicker: 'Anticipo confirmado', title: 'Preparando plan de desarrollo', desc: 'El gestor definirá las etapas y responsables de tu proyecto.', tab: 'development', cta: 'Ver desarrollo' }
  }
  if (p.status === 'en_desarrollo') {
    return isGestor
      ? { tone: '', kicker: 'En desarrollo', title: 'Actualizar etapas y revisión de calidad', desc: 'Marca etapas completadas, agrega extras si aplica y aprueba calidad para solicitar pago final.', tab: 'development', cta: 'Gestionar etapas' }
      : { tone: '', kicker: 'En progreso', title: 'Tu proyecto está en desarrollo', desc: 'Consulta el avance de cada etapa y los costos actualizados.', tab: 'development', cta: 'Ver avance' }
  }
  if (p.status === 'pendiente_pago') {
    return isGestor
      ? { tone: '', kicker: 'En espera', title: 'Esperando pago final del cliente', desc: 'La revisión de calidad fue aprobada. Cuando el cliente liquide el saldo podrás decidir la entrega.', tab: 'finances', cta: 'Ver costos y pagos' }
      : { tone: 'warn', kicker: 'Acción requerida', title: 'Desarrollo aprobado — realiza tu pago final', desc: 'Liquida el saldo pendiente en Costos y pagos para que el administrador revise y entregue el proyecto.', tab: 'finances', cta: 'Realizar pago final' }
  }
  if (p.status === 'pagado') {
    return isGestor
      ? { tone: 'done', kicker: 'Decisión requerida', title: 'Saldo liquidado — decide si entregar el proyecto', desc: 'Revisa el estado y elige si aprobar la entrega formal, retenerla o devolverla a desarrollo.', tab: 'development', cta: 'Decidir entrega' }
      : { tone: 'done', kicker: 'Pago completado', title: 'Pago liquidado — en decisión final de entrega', desc: 'El administrador revisará el proyecto y decidirá la entrega formal.', tab: 'development', cta: 'Ver estado' }
  }
  if (p.status === 'entregado') {
    return isGestor
      ? { tone: 'done', kicker: 'Proyecto completado', title: 'Entregado al cliente', desc: 'Puedes actualizar la previsualización para la vitrina o consultar los pagos.', tab: 'development', cta: 'Ver entrega' }
      : { tone: 'done', kicker: 'Proyecto entregado', title: p.is_public ? 'Publicado en la vitrina pública' : '¿Deseas publicarlo en la vitrina?', desc: p.is_public ? 'Tu proyecto es visible en la vitrina pública (puedes retirarlo cuando quieras).' : 'Como dueño del proyecto puedes decidir si mostrarlo en la vitrina pública.', tab: 'development', cta: 'Gestionar vitrina' }
  }
  return null
}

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
  const [tab, setTab] = useState('overview')
  const [showTechModal, setShowTechModal] = useState(false)
  const lastServerCurrency = useRef(null)

  const load = useCallback(() => {
    return api(`/projects/${id}`)
      .then((d) => {
        setData(d)
        const srvCur = String(d.project.currency.id)
        if (lastServerCurrency.current !== srvCur) {
          lastServerCurrency.current = srvCur
          setCurrencyId(srvCur)
        }
      })
      .catch((e) => setError(e.status === 404 ? 'No encontramos este proyecto.' : e.message))
  }, [id])

  useEffect(() => { load() }, [load])

  const refresh = useCallback(() => {
    setVersion((v) => v + 1)
    return load()
  }, [load])

  useLiveRefresh(refresh, { interval: 4000, enabled: !busy })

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
  if (!data) return <p className="note">Cargando proyecto…</p>

  const { project: p, comments } = data
  const needsInfo = p.status === 'requiere_informacion'
  const rejected = p.status === 'rechazado'
  const showQuoteTab = !needsInfo && !rejected
  const showDevTab = DEV_SHOWN.includes(p.status)
  const showFinanceTab = QUOTED.includes(p.status)

  const activeTab = (tab === 'quote' && !showQuoteTab)
    || (tab === 'development' && !showDevTab)
    || (tab === 'finances' && !showFinanceTab)
    ? 'overview'
    : tab

  const flowStatus = needsInfo ? 'solicitado' : rejected ? 'cotizado' : p.status
  const idx = STATUS_FLOW.indexOf(flowStatus)
  const nextStep = getNextStep(p, isGestor)
  const justifiedTechs = p.technologies.filter((t) => t.justification)
  const techWarnings = analyzeTechnologies(
    p.technologies,
    p.software_type,
    p.technologies.filter((t) => t.is_suggested),
  )

  return (
    <>
      <Link className="back-link" to={isGestor ? '/gestor' : '/panel'}>← Volver a proyectos</Link>

      {/* Encabezado compacto con metadatos clave y barra de progreso */}
      <section className="project-hero">
        <div className="project-hero-top">
          <div>
            <div className="project-title-row">
              <h1>{p.name}</h1>
              <span className={`chip s-${p.status}`}>{STATUS[p.status]}</span>
            </div>
            <div className="project-meta-strip">
              <span><strong>{p.software_type}</strong></span>
              <span>{p.country}</span>
              <span>Divisa: <strong>{p.currency.code}</strong></span>
              <span>Estimado: <strong>{formatMoney(p.client_estimate, p.currency)}</strong></span>
              {isGestor && p.owner?.name && <span>Cliente: <strong>{p.owner.name}</strong></span>}
            </div>
          </div>
          {p.editable && <Link className="btn" to={`/proyectos/${p.id}/editar`}>Editar proyecto</Link>}
        </div>

        <ol className={`flow${rejected ? ' muted' : ''}`} aria-label="Avance del proyecto">
          {STATUS_FLOW.map((s, i) => (
            <li key={s} className={i < idx ? 'done' : i === idx ? 'current' : ''}>{STATUS[s]}</li>
          ))}
        </ol>
      </section>

      {/* Tarjeta guiada de siguiente paso */}
      {nextStep && (
        <div className={`next-step ${nextStep.tone}`}>
          <div className="next-step-copy">
            <span className="next-step-kicker">{nextStep.kicker}</span>
            <strong>{nextStep.title}</strong>
            <span>{nextStep.desc}</span>
          </div>
          {nextStep.link && <Link className="btn" to={nextStep.link}>{nextStep.cta}</Link>}
          {nextStep.tab && activeTab !== nextStep.tab && (
            <button type="button" className="btn" onClick={() => setTab(nextStep.tab)}>
              {nextStep.cta} →
            </button>
          )}
        </div>
      )}

      {msg.text && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

      {/* Pestañas de gestion para evitar scroll infinito */}
      <div className="tabs project-tabs" role="tablist" aria-label="Secciones del proyecto">
        <button role="tab" aria-selected={activeTab === 'overview'} onClick={() => setTab('overview')}>
          Resumen
          {comments.length > 0 && <span className="tab-count">{comments.length}</span>}
        </button>
        {showQuoteTab && (
          <button role="tab" aria-selected={activeTab === 'quote'} onClick={() => setTab('quote')}>
            Cotización
            {nextStep?.tab === 'quote' && <span className="tab-dot" aria-hidden="true" />}
          </button>
        )}
        {showDevTab && (
          <button role="tab" aria-selected={activeTab === 'development'} onClick={() => setTab('development')}>
            Desarrollo
            {nextStep?.tab === 'development' && <span className="tab-dot" aria-hidden="true" />}
          </button>
        )}
        {showFinanceTab && (
          <button role="tab" aria-selected={activeTab === 'finances'} onClick={() => setTab('finances')}>
            Costos y pagos
            {nextStep?.tab === 'finances' && <span className="tab-dot" aria-hidden="true" />}
          </button>
        )}
      </div>

      {/* PESTAÑA 1: RESUMEN */}
      {activeTab === 'overview' && (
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
                <p className="hint" style={{ marginTop: '.5rem' }}>
                  Cada cambio queda registrado.
                  {p.status === 'cotizado' && ' Si hay una cotización vigente, el gestor tendrá que actualizarla.'}
                </p>
              </form>
            )}
          </div>

          <div className="stack">
            <div className="card">
              <h2>Tecnologías ({p.technologies.length})</h2>
              <ul className="tech-chips">
                {p.technologies.map((t) => (
                  <li key={t.id} className={`tech-chip${t.is_suggested ? ' suggested' : ''}`}>
                    <span>{t.name}</span>
                    <em className={`tag${t.is_suggested ? ' suggested' : ''}`}>
                      {t.is_suggested ? 'Sugerida' : 'Elegida por el cliente'}
                    </em>
                  </li>
                ))}
              </ul>
              {justifiedTechs.length > 0 && (
                <details className="tech-justifications" open={p.technologies.length <= 5}>
                  <summary>Ver justificaciones de tecnologías sugeridas ({justifiedTechs.length})</summary>
                  <ul className="tech-list">
                    {justifiedTechs.map((t) => (
                      <li key={t.id}>
                        <strong>{t.name}</strong>
                        <small>{t.justification}</small>
                      </li>
                    ))}
                  </ul>
                </details>
              )}
              {techWarnings.length > 0 && (
                <div className="tech-alert" role="note">
                  <div className="tech-alert-head">
                    <strong>⚠ Hay {techWarnings.length} aviso{techWarnings.length > 1 ? 's' : ''} por tecnologías equivalentes</strong>
                    <button type="button" className="btn ghost small" onClick={() => setShowTechModal(true)}>
                      Ver qué podría pasar
                    </button>
                  </div>
                  <p style={{ margin: 0, fontSize: '.86rem' }}>
                    {techWarnings.map((w) => w.title).join(' · ')}
                  </p>
                </div>
              )}
            </div>

            {isGestor && p.status === 'solicitado' && (
              <details className="card collapsible">
                <summary>¿Falta información? Pedir aclaraciones al cliente</summary>
                <form className="form" style={{ margin: 0, maxWidth: 'none' }} onSubmit={askInfo}>
                  <label>Mensaje para el cliente
                    <textarea required value={note} onChange={(e) => setNote(e.target.value)} placeholder="Indica qué datos necesitas para cotizar…" />
                  </label>
                  <div><button className="btn ghost" disabled={busy}>Pedir más información</button></div>
                </form>
              </details>
            )}

            <CommentsCard projectId={p.id} comments={comments} onChange={refresh} />
          </div>
        </div>
      )}

      {/* PESTAÑA 2: COTIZACIÓN Y PRECIOS POR PAÍS */}
      {activeTab === 'quote' && showQuoteTab && (
        <div className="panel" style={{ marginTop: 0 }}>
          <QuotePanel project={p} isGestor={isGestor} version={version} onChange={refresh} />
          {QUOTED.includes(p.status) && <PricesPanel project={p} version={version} />}
        </div>
      )}

      {/* PESTAÑA 3: DESARROLLO Y ENTREGA */}
      {activeTab === 'development' && showDevTab && (
        <div className="panel" style={{ marginTop: 0 }}>
          <DevelopmentPanel project={p} isGestor={isGestor} version={version} onChange={refresh} />
        </div>
      )}

      {/* PESTAÑA 4: COSTOS Y PAGOS */}
      {activeTab === 'finances' && showFinanceTab && (
        <div className="panel" style={{ marginTop: 0 }}>
          <FinancePanel project={p} isGestor={isGestor} version={version} onChange={refresh} />
        </div>
      )}

      {showTechModal && (
        <TechWarningModal
          warnings={techWarnings}
          onClose={() => setShowTechModal(false)}
        />
      )}
    </>
  )
}
