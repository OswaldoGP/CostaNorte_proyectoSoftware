export const BRAND = 'Plataforma de desarrollo' // TODO: nombre real del proyecto

export const homeFor = (user) => (user?.role === 'gestor' ? '/gestor' : '/panel')

// RN09 (+ dos estados que aparecen en los diagramas)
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
