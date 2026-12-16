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

// Fecha y hora. Los valores 'YYYY-MM-DD HH:MM:SS' que manda la BD estan en UTC.
export function formatDate(d) {
  if (!d) return '—'
  const s = typeof d === 'string' && /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(d)
    ? `${d.replace(' ', 'T')}Z`
    : d
  return new Date(s).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })
}

// Solo fecha ('YYYY-MM-DD'), sin desfase de zona horaria.
export function formatDay(d) {
  if (!d) return '—'
  const [y, m, day] = String(d).slice(0, 10).split('-').map(Number)
  return new Date(y, m - 1, day).toLocaleDateString('es-MX', { dateStyle: 'medium' })
}

// Nombres legibles de las acciones del registro de auditoria
export const ACTION_LABELS = {
  'usuario.registrado': 'Usuario registrado',
  'usuario.inicio_sesion': 'Inicio de sesión',
  'usuario.cierre_sesion': 'Cierre de sesión',
  'usuario.creado_por_gestor': 'Cliente registrado por el gestor',
  'usuario.gestor_creado_por_consola': 'Gestor creado por consola',
  'proyecto.creado': 'Proyecto creado',
  'proyecto.actualizado': 'Proyecto actualizado',
  'proyecto.estado_cambiado': 'Cambio de estado',
  'proyecto.divisa_cambiada': 'Cambio de divisa',
  'proyecto.cerrado_rechazado': 'Proyecto cerrado como rechazado',
  'proyecto.entregado': 'Proyecto entregado',
  'entrega.rechazada': 'Entrega no aprobada / retenida',
  'proyecto.publicado': 'Proyecto publicado',
  'proyecto.despublicado': 'Proyecto despublicado',
  'proyecto.previsualizacion_registrada': 'Previsualización registrada',
  'cotizacion.creada': 'Cotización creada',
  'cotizacion.aceptada': 'Cotización aceptada',
  'cotizacion.aceptada_por_gestor': 'Cotización aceptada (por el gestor)',
  'cotizacion.rechazada': 'Cotización rechazada',
  'cotizacion.rechazada_por_gestor': 'Cotización rechazada (por el gestor)',
  'divisa.conversion': 'Conversión de divisa',
  'divisa.tasa_configurada': 'Tasa configurada',
  'pago.anticipo_registrado': 'Anticipo registrado',
  'pago.final_registrado': 'Pago final registrado',
  'pago.final_solicitado': 'Pago final solicitado',
  'etapas.agregadas': 'Etapas agregadas',
  'etapa.actualizada': 'Etapa actualizada',
  'extra.agregado': 'Extra agregado',
  'calidad.aprobada': 'Revisión de calidad aprobada',
  'calidad.observaciones': 'Observaciones de calidad',
  'comentario.creado': 'Comentario',
  'reporte.generado': 'Reporte generado',
  'reporte.consultado': 'Reporte consultado',
  'auditoria.correccion': 'Corrección de registro',
  'bd.exportada': 'Base de datos exportada',
  'bd.importada': 'Base de datos importada',
}
