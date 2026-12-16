import { Link } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { homeFor } from '../utils'

const STEPS = [
  ['Solicitas', 'Describes el software que necesitas, las tecnologías y tu divisa.'],
  ['Cotizamos', 'Recibes una cotización con el desglose y cada extra justificado.'],
  ['Anticipo', 'Al aceptar la cotización registras el anticipo y arrancamos.'],
  ['Desarrollo', 'Sigues el avance por etapas y los costos desde tu panel.'],
  ['Pago y entrega', 'Liquidas el saldo y recibes el software terminado.'],
]

export default function Home() {
  const { user } = useAuth()

  return (
    <>
      <section className="hero">
        <h1>Tu software, cotizado con claridad y seguido paso a paso.</h1>
        <p>
          Cuéntanos qué necesitas. Te sugerimos las tecnologías, te damos una cotización
          transparente y puedes ver el avance de tu proyecto en todo momento.
        </p>
        <Link to={user ? homeFor(user) : '/registro'} className="btn big">
          {user ? 'Ir a mi panel' : 'Solicitar un desarrollo'}
        </Link>
      </section>

      <section>
        <h2>Cómo funciona</h2>
        <ol className="steps">
          {STEPS.map(([title, text]) => (
            <li key={title}>
              <strong>{title}</strong>
              <span>{text}</span>
            </li>
          ))}
        </ol>
      </section>

      {/* TODO: reemplazar por los datos reales del equipo */}
      <section id="contacto">
        <h2>Contacto</h2>
        <p>
          ¿Prefieres no registrarte? Escríbenos y registramos tu solicitud por ti.
        </p>
        <ul className="contact">
          <li>Correo: contacto@ejemplo.com</li>
          <li>Teléfono: 55 0000 0000</li>
          <li>Redes: <a href="#">Facebook</a> · <a href="#">Instagram</a> · <a href="#">LinkedIn</a></li>
        </ul>
      </section>
    </>
  )
}
