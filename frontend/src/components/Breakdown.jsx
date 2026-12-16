import { formatMoney } from '../utils'
import '../quotes.css'

const MXN = { symbol: '$', code: 'MXN' }

// Desglose de una cotizacion: (base + extras) x tipo de cambio + IVA (RN12, RN27)
export default function Breakdown({ data, currency }) {
  const ivaPct = Math.round(Number(data.iva_rate) * 100)

  return (
    <dl className="facts breakdown">
      <dt>Precio base</dt><dd>{formatMoney(data.base_price, MXN)}</dd>
      <dt>Extras</dt><dd>{formatMoney(data.extras_amount, MXN)}</dd>
      <dt>Subtotal</dt><dd>{formatMoney(data.subtotal_mxn, MXN)}</dd>
      <dt>Tipo de cambio</dt><dd>1 MXN = {Number(data.exchange_rate)} {currency.code}</dd>
      <dt>Subtotal en {currency.code}</dt><dd>{formatMoney(data.subtotal, currency)}</dd>
      <dt>IVA ({ivaPct}%)</dt><dd>{formatMoney(data.iva_amount, currency)}</dd>
      <dt className="total">Total</dt><dd className="total">{formatMoney(data.total, currency)}</dd>
    </dl>
  )
}
