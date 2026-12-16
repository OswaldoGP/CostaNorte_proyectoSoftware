import { useState } from 'react'
import { api } from '../api'
import { formatDate } from '../utils'
import '../development.css'

export default function CommentsCard({ projectId, comments, onChange }) {
  const [body, setBody] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      await api(`/projects/${projectId}/comments`, { method: 'POST', body: { body } })
      setBody('')
      onChange()
    } catch (err) {
      setError(Object.values(err.errors ?? {})[0]?.[0] ?? err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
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

      <form className="comment-form" onSubmit={submit}>
        <textarea value={body} onChange={(e) => setBody(e.target.value)} placeholder="Escribe un mensaje…" aria-label="Mensaje" required />
        {error && <span className="error">{error}</span>}
        <div><button className="btn ghost" disabled={busy || !body.trim()}>Enviar mensaje</button></div>
      </form>
    </div>
  )
}
