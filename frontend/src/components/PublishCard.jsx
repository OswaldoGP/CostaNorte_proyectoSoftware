import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'

// RN28: solo el cliente decide publicar, y solo con el proyecto entregado.
export default function PublishCard({ projectId, delivery, onChange }) {
  const [summary, setSummary] = useState(delivery.public_summary ?? '')
  const [busy, setBusy] = useState(false)
  const [msg, setMsg] = useState(null)

  const run = async (path, body, okText) => {
    setBusy(true)
    setMsg(null)
    try {
      await api(`/projects/${projectId}/${path}`, { method: 'POST', body })
      setMsg({ type: 'ok', text: okText })
      onChange()
    } catch (err) {
      setMsg({ type: 'error', text: Object.values(err.errors ?? {})[0]?.[0] ?? err.message })
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="card form" style={{ maxWidth: 'none', margin: 0 }}>
      <h3 style={{ margin: 0 }}>Vitrina pública</h3>
      {msg && <p className={msg.type === 'ok' ? 'ok' : 'error'} role="status">{msg.text}</p>}

      {delivery.is_public ? (
        <>
          <p style={{ margin: 0 }}>Tu proyecto está publicado. <Link to={`/vitrina/${projectId}`}>Ver cómo se ve</Link></p>
          <p className="hint">Solo se muestran la descripción, las tecnologías y la previsualización. Nunca el código, los costos ni tus datos de contacto.</p>
          <div><button className="btn ghost" disabled={busy} onClick={() => run('unpublish', {}, 'El proyecto ya no es público.')}>Dejar de publicar</button></div>
        </>
      ) : !delivery.preview_url ? (
        <p className="hint">Podrás publicarlo cuando el gestor registre la previsualización del proyecto.</p>
      ) : (
        <>
          <p className="hint">Si quieres, puedes mostrar tu proyecto en la vitrina. Es opcional y tú decides.</p>
          <label>Descripción para la vitrina
            <textarea value={summary} onChange={(e) => setSummary(e.target.value)} placeholder="¿Qué hace tu proyecto y para quién es?" />
          </label>
          <div><button className="btn" disabled={busy} onClick={() => run('publish', { public_summary: summary }, 'Proyecto publicado.')}>Publicar proyecto</button></div>
        </>
      )}
    </div>
  )
}
