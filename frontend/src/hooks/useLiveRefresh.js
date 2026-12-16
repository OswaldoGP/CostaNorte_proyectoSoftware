import { useEffect, useRef } from 'react'

const CHANNEL_NAME = 'costanorte-live-sync'
const STORAGE_KEY = 'costanorte:last_update'
const LOCAL_EVENT = 'costanorte:live-update'

let channel = null
function getChannel() {
  if (typeof BroadcastChannel === 'undefined') return null
  if (!channel) channel = new BroadcastChannel(CHANNEL_NAME)
  return channel
}

/** Notifica a todas las pestañas abiertas que hubo un cambio en el servidor. */
export function notifyLiveUpdate(path = '') {
  const payload = { path, at: Date.now() }
  try {
    getChannel()?.postMessage(payload)
  } catch {
    // Ignorar si BroadcastChannel no esta disponible
  }
  try {
    localStorage.setItem(STORAGE_KEY, String(payload.at))
  } catch {
    // Ignorar si localStorage esta restringido
  }
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent(LOCAL_EVENT, { detail: payload }))
  }
}

/**
 * Mantiene los datos sincronizados en tiempo real:
 * - Refresco instantaneo al recibir cambios desde otra pestaña (BroadcastChannel / storage).
 * - Refresco al volver a enfocar la ventana o pestaña.
 * - Sondeo ligero periodico mientras la pestaña esta visible (se pausa en segundo plano).
 */
export function useLiveRefresh(callback, { interval = 4000, enabled = true } = {}) {
  const cbRef = useRef(callback)
  const inFlight = useRef(false)
  const lastRun = useRef(0)

  useEffect(() => {
    cbRef.current = callback
  }, [callback])

  useEffect(() => {
    if (!enabled) return

    const trigger = (minGapMs = 0) => {
      if (document.visibilityState !== 'visible') return
      if (typeof navigator !== 'undefined' && navigator.onLine === false) return
      const now = Date.now()
      if (minGapMs > 0 && now - lastRun.current < minGapMs) return
      if (inFlight.current) return

      lastRun.current = now
      inFlight.current = true
      Promise.resolve()
        .then(() => cbRef.current?.())
        .catch(() => {})
        .finally(() => {
          inFlight.current = false
        })
    }

    const timer = interval > 0 ? setInterval(() => trigger(), interval) : null

    const onFocus = () => trigger(1000)
    const onVisible = () => {
      if (document.visibilityState === 'visible') trigger(800)
    }
    const onOnline = () => trigger(0)
    const onStorage = (e) => {
      if (e.key === STORAGE_KEY) trigger(300)
    }

    window.addEventListener('focus', onFocus)
    document.addEventListener('visibilitychange', onVisible)
    window.addEventListener('online', onOnline)
    window.addEventListener('storage', onStorage)

    const ch = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel(CHANNEL_NAME) : null
    if (ch) {
      ch.onmessage = () => trigger(200)
    }

    return () => {
      if (timer) clearInterval(timer)
      window.removeEventListener('focus', onFocus)
      document.removeEventListener('visibilitychange', onVisible)
      window.removeEventListener('online', onOnline)
      window.removeEventListener('storage', onStorage)
      ch?.close()
    }
  }, [interval, enabled])
}
