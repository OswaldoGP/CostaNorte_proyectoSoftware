export const BRAND = 'Plataforma de desarrollo' // TODO: nombre real del proyecto

export const homeFor = (user) => (user?.role === 'gestor' ? '/gestor' : '/panel')

// RN09 (+ dos estados laterales que aparecen en los diagramas)
export const STATUS = {
  solicitado: 'Solicitado',
  requiere_informacion: 'Requiere información',
  cotizado: 'Cotizado',
  anticipo_recibido: 'Anticipo recibido',
  en_desarrollo: 'En desarrollo',
  pendiente_pago: 'Pendiente de pago',
  pagado: 'Pagado',
  entregado: 'Entregado',
  rechazado: 'Rechazado',
}

// Orden oficial del flujo (RN09)
export const STATUS_FLOW = [
  'solicitado', 'cotizado', 'anticipo_recibido', 'en_desarrollo',
  'pendiente_pago', 'pagado', 'entregado',
]

export function formatMoney(amount, currency) {
  if (amount == null || !currency) return '—'
  const n = Number(amount).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  return `${currency.symbol}${n} ${currency.code}`
}

export const formatDate = (d) =>
  new Date(d).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })
