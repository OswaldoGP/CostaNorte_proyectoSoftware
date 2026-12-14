import { useEffect, useState } from 'react'
import { api } from '../api'

let cache = null

// Catalogos (divisas, tecnologias, tipos, paises, estados). Se piden una sola vez.
export function useCatalogs() {
  const [data, setData] = useState(cache)

  useEffect(() => {
    if (cache) return
    api('/catalogs').then((d) => { cache = d; setData(d) }).catch(() => {})
  }, [])

  return data
}
