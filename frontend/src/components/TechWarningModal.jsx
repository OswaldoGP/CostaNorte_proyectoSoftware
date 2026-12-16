import { useEffect } from 'react'

/**
 * Mini ventana (modal) que explica que podria pasar al elegir tecnologias redundantes.
 */
export default function TechWarningModal({
  warnings,
  onClose,
  onKeepRecommended,
  onContinue,
  continueLabel = 'Entiendo, guardar de todas formas',
}) {
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') onClose() }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [onClose])

  if (!warnings?.length) return null

  return (
    <div className="modal-backdrop" role="presentation" onClick={onClose}>
      <div
        className="modal-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tech-warn-title"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="modal-head">
          <div>
            <span className="modal-kicker">Alerta de tecnologías</span>
            <h2 id="tech-warn-title">Detectamos tecnologías que hacen lo mismo</h2>
          </div>
          <button type="button" className="modal-close" aria-label="Cerrar ventana" onClick={onClose}>×</button>
        </div>

        <p className="hint" style={{ margin: 0 }}>
          Puedes mantener tu selección si lo necesitas (RN06), pero te avisamos qué podría pasar en tu proyecto al combinar herramientas equivalentes:
        </p>

        <ul className="tech-warn-list">
          {warnings.map((w) => (
            <li key={w.id} className={`tech-warn-item ${w.severity}`}>
              <div className="tech-warn-head">
                <strong>{w.title}</strong>
                <span className="tech-warn-cat">{w.categoryLabel}</span>
              </div>
              <p className="tech-warn-impact"><strong>Qué podría pasar:</strong> {w.impact}</p>
              <p className="tech-warn-rec"><strong>Sugerencia:</strong> {w.recommendation}</p>
            </li>
          ))}
        </ul>

        <div className="modal-actions">
          <button type="button" className="btn ghost" onClick={onClose}>
            {onContinue ? 'Ajustar selección' : 'Entendido'}
          </button>
          {onKeepRecommended && (
            <button type="button" className="btn ghost" onClick={onKeepRecommended}>
              Simplificar automáticamente
            </button>
          )}
          {onContinue && (
            <button type="button" className="btn" onClick={onContinue}>
              {continueLabel}
            </button>
          )}
        </div>
      </div>
    </div>
  )
}
