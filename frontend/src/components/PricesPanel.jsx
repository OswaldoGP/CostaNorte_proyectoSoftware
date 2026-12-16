import { useEffect, useState } from 'react'
import { api } from '../api'
import { useCatalogs } from '../hooks/useCatalogs'
import Breakdown from './Breakdown'
import '../quotes.css'

// RN27: el selector de pais muestra los precios desglosados en la divisa correspondiente.
export default function PricesPanel({ project, version }) {
  const catalogs = useCatalogs()
  const [country, setCountry] = useState(project.country)
  const [data, setData] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api(`/projects/${project.id}/prices?country=${encodeURIComponent(country)}`)
      .then((d) => { setData(d); setError('') })
      .catch((e) => { setData(null); setError(Object.values(e.errors ?? {})[0]?.[0] ?? e.message) })
  }, [project.id, country, version])

  if (!catalogs) return null
  // Sin cotizacion vigente (por ejemplo tras un rechazo) no hay precios que mostrar: no se muestra el panel
  if (error.startsWith('Aún no hay una cotización')) return null

  return (
    <div className="card">
      <h3 style={{ marginTop: 0 }}>Precios por país</h3>
      <label className="inline-form" style={{ marginBottom: '1rem' }}>
        <span>País</span>
        <select value={country} onChange={(e) => setCountry(e.target.value)}>
          {catalogs.countries.map((c) => <option key={c}>{c}</option>)}
        </select>
      </label>

      {error && <p className="error">{error}</p>}
      {data && (
        <>
          <Breakdown data={data} currency={data.currency} />
          {data.is_reference && (
            <p className="hint" style={{ marginTop: '.75rem' }}>
              Referencia con la tasa de hoy. La cotización oficial conserva la tasa con la que se registró.
            </p>
          )}
        </>
      )}
    </div>
  )
}
