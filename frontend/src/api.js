import { notifyLiveUpdate } from './hooks/useLiveRefresh'

const BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api'
const KEY = 'token'

export const getToken = () => localStorage.getItem(KEY)
export const setToken = (t) => (t ? localStorage.setItem(KEY, t) : localStorage.removeItem(KEY))

export class ApiError extends Error {
  constructor(message, status, errors) {
    super(message)
    this.status = status
    this.errors = errors || {}
  }
}

export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' }
  const token = getToken()
  if (token) headers.Authorization = `Bearer ${token}`
  if (body) headers['Content-Type'] = 'application/json'

  let res
  try {
    res = await fetch(`${BASE}${path}`, {
      method,
      headers,
      body: body ? JSON.stringify(body) : undefined,
    })
  } catch {
    throw new ApiError('No se pudo conectar con el servidor.', 0)
  }

  const data = await res.json().catch(() => null)
  if (!res.ok) throw new ApiError(data?.message ?? 'Ocurrió un error.', res.status, data?.errors)
  if (method !== 'GET' && !path.endsWith('/quotes/preview')) notifyLiveUpdate(path)
  return data
}

export async function apiUpload(path, formData) {
  const headers = { Accept: 'application/json' }
  const token = getToken()
  if (token) headers.Authorization = `Bearer ${token}`

  let res
  try {
    res = await fetch(`${BASE}${path}`, {
      method: 'POST',
      headers,
      body: formData,
    })
  } catch {
    throw new ApiError('No se pudo conectar con el servidor.', 0)
  }

  const data = await res.json().catch(() => null)
  if (!res.ok) throw new ApiError(data?.message ?? 'Ocurrió un error.', res.status, data?.errors)
  notifyLiveUpdate(path)
  return data
}

export async function apiDownload(path, fallbackFilename) {
  const headers = { Accept: '*/*' }
  const token = getToken()
  if (token) headers.Authorization = `Bearer ${token}`

  let res
  try {
    res = await fetch(`${BASE}${path}`, { method: 'GET', headers })
  } catch {
    throw new ApiError('No se pudo conectar con el servidor.', 0)
  }

  if (!res.ok) {
    const data = await res.json().catch(() => null)
    throw new ApiError(data?.message ?? 'No se pudo descargar el archivo.', res.status, data?.errors)
  }

  const disposition = res.headers.get('Content-Disposition') || ''
  const match = disposition.match(/filename="?([^";]+)"?/i)
  const filename = match?.[1] || fallbackFilename
  const blob = await res.blob()

  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  URL.revokeObjectURL(url)

  return { filename, size: blob.size }
}
