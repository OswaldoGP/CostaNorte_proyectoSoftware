import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api'
import TechWarningModal from '../components/TechWarningModal'
import { useAuth } from '../context/AuthContext'
import { useCatalogs } from '../hooks/useCatalogs'
import { analyzeTechnologies } from '../techConflicts'
import '../projects.css'

// Crear (cliente o gestor) y editar un proyecto antes de cotizar. RN05, RN06.
export default function ProjectForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const { user } = useAuth()
  const isGestor = user.role === 'gestor'
  const navigate = useNavigate()
  const catalogs = useCatalogs()

  const [form, setForm] = useState({
    user_id: '', name: '', software_type: '', description: '', country: '', currency_id: '',
    client_estimate: '',
    contact_name: isGestor ? '' : user.name,
    contact_email: isGestor ? '' : user.email,
    contact_phone: isGestor ? '' : user.phone ?? '',
  })
  const [selected, setSelected] = useState([])
  const [suggested, setSuggested] = useState([])
  const [clients, setClients] = useState([])
  const [errors, setErrors] = useState({})
  const [general, setGeneral] = useState('')
  const [loaded, setLoaded] = useState(!isEdit)
  const [busy, setBusy] = useState(false)
  const [currencyLabel, setCurrencyLabel] = useState('')
  const [modalMode, setModalMode] = useState(null) // 'info' | 'confirm' | null

  const touched = useRef(false)      // el usuario ya cambio las tecnologias a mano
  const currencyTouched = useRef(false) // el usuario ya eligio divisa manualmente
  const skipFirst = useRef(isEdit)   // al editar no pisamos la seleccion guardada

  // Cargar proyecto al editar
  useEffect(() => {
    if (!isEdit) return
    api(`/projects/${id}`)
      .then(({ project: p }) => {
        if (!p.editable) {
          setGeneral('Este proyecto ya fue cotizado y no puede editarse. Pide los cambios al gestor.')
          return
        }
        setForm((f) => ({
          ...f,
          name: p.name, software_type: p.software_type, description: p.description ?? '',
          country: p.country, client_estimate: p.client_estimate,
          contact_name: p.contact.name, contact_email: p.contact.email, contact_phone: p.contact.phone,
        }))
        setSelected(p.technologies.map((t) => t.id))
        setCurrencyLabel(`${p.currency.code}`)
        setLoaded(true)
      })
      .catch((e) => setGeneral(e.status === 404 ? 'No encontramos este proyecto.' : e.message))
  }, [id, isEdit])

  // El gestor elige a que cliente pertenece el proyecto (RN03)
  useEffect(() => {
    if (isGestor && !isEdit) api('/gestor/clients').then(setClients).catch(() => {})
  }, [isGestor, isEdit])

  // RN06: sugerir tecnologias al cambiar el tipo de software
  useEffect(() => {
    if (!form.software_type) return
    let alive = true
    api(`/technologies/suggest?software_type=${encodeURIComponent(form.software_type)}`)
      .then((r) => {
        if (!alive) return
        setSuggested(r.suggested)
        if (skipFirst.current) { skipFirst.current = false; return }
        if (!touched.current) setSelected(r.suggested.map((s) => s.id))
      })
      .catch(() => {})
    return () => { alive = false }
  }, [form.software_type])

  const set = (field) => (e) => setForm({ ...form, [field]: e.target.value })

  const pickCountry = (e) => {
    const country = e.target.value
    const next = { ...form, country }
    if (!isEdit && !currencyTouched.current && catalogs?.country_currency) {
      const code = catalogs.country_currency[country]
      const match = code ? catalogs.currencies.find((c) => c.code === code) : null
      if (match) next.currency_id = String(match.id)
    }
    setForm(next)
  }

  const pickCurrency = (e) => {
    currencyTouched.current = true
    setForm({ ...form, currency_id: e.target.value })
  }

  const pickClient = (e) => {
    const c = clients.find((x) => String(x.id) === e.target.value)
    setForm({
      ...form,
      user_id: e.target.value,
      contact_name: c ? c.name : form.contact_name,
      contact_email: c ? c.email : form.contact_email,
      contact_phone: c ? c.phone ?? '' : form.contact_phone,
    })
  }

  const toggleTech = (techId) => {
    touched.current = true
    setSelected((s) => (s.includes(techId) ? s.filter((x) => x !== techId) : [...s, techId]))
  }

  const selectedTechs = useMemo(
    () => (catalogs?.technologies ?? []).filter((t) => selected.includes(t.id)),
    [catalogs, selected],
  )
  const techWarnings = useMemo(
    () => analyzeTechnologies(selectedTechs, form.software_type, suggested),
    [selectedTechs, form.software_type, suggested],
  )

  const keepOnlyInWarning = (warning) => {
    touched.current = true
    const removeIds = new Set(
      warning.techs.filter((t) => !warning.keep || t.id !== warning.keep.id).map((t) => t.id),
    )
    setSelected((prev) => prev.filter((id) => !removeIds.has(id)))
  }

  const simplifyAllWarnings = () => {
    touched.current = true
    const removeIds = new Set()
    for (const w of techWarnings) {
      for (const t of w.techs) {
        if (!w.keep || t.id !== w.keep.id) removeIds.add(t.id)
      }
    }
    setSelected((prev) => prev.filter((id) => !removeIds.has(id)))
    setModalMode(null)
  }

  const doSubmit = async () => {
    setModalMode(null)
    setBusy(true)
    setErrors({})
    setGeneral('')

    const body = {
      name: form.name, software_type: form.software_type, description: form.description,
      country: form.country, client_estimate: form.client_estimate,
      contact_name: form.contact_name, contact_email: form.contact_email, contact_phone: form.contact_phone,
      technology_ids: selected,
    }
    if (!isEdit) {
      body.currency_id = Number(form.currency_id)
      if (isGestor) body.user_id = Number(form.user_id)
    }

    try {
      const p = await api(isEdit ? `/projects/${id}` : '/projects', { method: isEdit ? 'PATCH' : 'POST', body })
      navigate(`/proyectos/${p.data?.id ?? p.id}`)
    } catch (err) {
      if (err.status === 422) setErrors(err.errors)
      else setGeneral(err.message)
    } finally {
      setBusy(false)
    }
  }

  const submit = async (e) => {
    e.preventDefault()
    if (techWarnings.length > 0) {
      setModalMode('confirm')
      return
    }
    await doSubmit()
  }

  const err = (name) => errors[name]?.[0]
  const techError = err('technology_ids') ?? Object.entries(errors).find(([k]) => k.startsWith('technology_ids.'))?.[1]?.[0]

  if (!catalogs || !loaded) {
    return general ? (
      <>
        <p className="banner bad">{general}</p>
        <Link to={`/proyectos/${id}`}>Volver al proyecto</Link>
      </>
    ) : <p className="note">Cargando…</p>
  }

  const suggestedMap = Object.fromEntries(suggested.map((s) => [s.id, s]))

  return (
    <form className="card form wide" onSubmit={submit}>
      <h1>{isEdit ? 'Editar proyecto' : 'Solicitar proyecto'}</h1>
      {general && <p className="error" role="alert">{general}</p>}

      {isGestor && !isEdit && (
        <label>Cliente
          <select required value={form.user_id} onChange={pickClient} aria-invalid={Boolean(err('user_id'))}>
            <option value="">Elige un cliente</option>
            {clients.map((c) => <option key={c.id} value={c.id}>{c.name} ({c.email})</option>)}
          </select>
          {err('user_id') && <span className="error">{err('user_id')}</span>}
        </label>
      )}

      <label>Nombre del proyecto
        <input value={form.name} onChange={set('name')} required aria-invalid={Boolean(err('name'))} />
        {err('name') && <span className="error">{err('name')}</span>}
      </label>

      <label>Tipo de software
        <select required value={form.software_type} onChange={set('software_type')} aria-invalid={Boolean(err('software_type'))}>
          <option value="">Elige un tipo</option>
          {catalogs.software_types.map((t) => <option key={t}>{t}</option>)}
        </select>
        {err('software_type') && <span className="error">{err('software_type')}</span>}
      </label>

      <label>¿Qué necesitas?
        <textarea value={form.description} onChange={set('description')} required aria-invalid={Boolean(err('description'))} />
        {err('description') && <span className="error">{err('description')}</span>}
      </label>

      <fieldset className="techs">
        <legend>Tecnologías</legend>
        {suggested.length > 0 && (
          <p className="hint">Te sugerimos las marcadas según el tipo de software. Puedes quitarlas o agregar otras.</p>
        )}
        {!form.software_type && <p className="hint">Elige primero el tipo de software para ver sugerencias.</p>}
        {catalogs.technologies.map((t) => {
          const sug = suggestedMap[t.id]
          return (
            <label className="check" key={t.id}>
              <input type="checkbox" checked={selected.includes(t.id)} onChange={() => toggleTech(t.id)} />
              <span>
                <strong>{t.name}</strong>
                {sug && <em className="tag">Sugerida</em>}
                {sug && <small>{sug.reason}</small>}
              </span>
            </label>
          )
        })}
        {techError && <span className="error">{techError}</span>}

        {techWarnings.length > 0 && (
          <div className="tech-alert" role="alert">
            <div className="tech-alert-head">
              <strong>⚠ Aviso: seleccionaste tecnologías que cumplen la misma función ({techWarnings.length})</strong>
              <div className="tech-alert-actions">
                <button type="button" className="btn ghost small" onClick={() => setModalMode('info')}>
                  ¿Qué podría pasar?
                </button>
                <button type="button" className="btn ghost small" onClick={simplifyAllWarnings}>
                  Simplificar selección
                </button>
              </div>
            </div>
            <ul>
              {techWarnings.map((w) => (
                <li key={w.id}>
                  <div className="tech-alert-row">
                    <strong>{w.title}</strong>
                    {w.keep && (
                      <button type="button" className="btn ghost small" onClick={() => keepOnlyInWarning(w)}>
                        Dejar solo {w.keep.name}
                      </button>
                    )}
                  </div>
                  <p>{w.impact}</p>
                </li>
              ))}
            </ul>
          </div>
        )}
      </fieldset>

      <div className="grid2">
        <label>País
          <select required value={form.country} onChange={pickCountry} aria-invalid={Boolean(err('country'))}>
            <option value="">Elige un país</option>
            {catalogs.countries.map((c) => <option key={c}>{c}</option>)}
          </select>
          {err('country') && <span className="error">{err('country')}</span>}
        </label>

        {isEdit ? (
          <label>Divisa
            <input value={currencyLabel} disabled />
            <span className="hint">Cámbiala desde el detalle del proyecto.</span>
          </label>
        ) : (
          <label>Divisa
            <select required value={form.currency_id} onChange={pickCurrency} aria-invalid={Boolean(err('currency_id'))}>
              <option value="">Elige una divisa</option>
              {catalogs.currencies.map((c) => <option key={c.id} value={c.id}>{c.code} · {c.name}</option>)}
            </select>
            {err('currency_id') && <span className="error">{err('currency_id')}</span>}
          </label>
        )}
      </div>

      <label>Estimado de precio
        <input type="number" min="0" step="0.01" required value={form.client_estimate} onChange={set('client_estimate')}
          aria-invalid={Boolean(err('client_estimate'))} />
        <span className="hint">Es solo una referencia. El precio final lo define la cotización del gestor.</span>
        {err('client_estimate') && <span className="error">{err('client_estimate')}</span>}
      </label>

      <div className="grid2">
        <label>Nombre de contacto
          <input value={form.contact_name} onChange={set('contact_name')} required aria-invalid={Boolean(err('contact_name'))} />
          {err('contact_name') && <span className="error">{err('contact_name')}</span>}
        </label>
        <label>Teléfono de contacto
          <input type="tel" value={form.contact_phone} onChange={set('contact_phone')} required aria-invalid={Boolean(err('contact_phone'))} />
          {err('contact_phone') && <span className="error">{err('contact_phone')}</span>}
        </label>
      </div>
      <label>Correo de contacto
        <input type="email" value={form.contact_email} onChange={set('contact_email')} required aria-invalid={Boolean(err('contact_email'))} />
        {err('contact_email') && <span className="error">{err('contact_email')}</span>}
      </label>

      <div className="inline-form">
        <button className="btn" disabled={busy}>{busy ? 'Guardando…' : isEdit ? 'Guardar cambios' : 'Enviar solicitud'}</button>
        <Link to={isEdit ? `/proyectos/${id}` : isGestor ? '/gestor' : '/panel'}>Cancelar</Link>
      </div>

      {modalMode && (
        <TechWarningModal
          warnings={techWarnings}
          onClose={() => setModalMode(null)}
          onKeepRecommended={simplifyAllWarnings}
          onContinue={modalMode === 'confirm' ? doSubmit : undefined}
          continueLabel={isEdit ? 'Entiendo, guardar cambios' : 'Entiendo, enviar solicitud'}
        />
      )}
    </form>
  )
}
