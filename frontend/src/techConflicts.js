const CATEGORY_LABELS = {
  frontend: 'Frontend (interfaz web)',
  backend: 'Backend (servidor / API)',
  'móvil': 'Desarrollo móvil',
  movil: 'Desarrollo móvil',
  bd: 'Base de datos',
  devops: 'Infraestructura / DevOps',
}

const RELATIONAL_DBS = new Set(['MariaDB', 'PostgreSQL', 'MySQL'])

/**
 * Analiza la lista de tecnologias seleccionadas y detecta redundancias
 * (varias tecnologias que cumplen la misma funcion) o desajustes de alcance.
 *
 * @param {Array<{id:number, name:string, category?:string}>} selectedTechs
 * @param {string} [softwareType]
 * @param {Array<{id:number, name:string}>} [suggestedTechs]
 */
export function analyzeTechnologies(selectedTechs, softwareType = '', suggestedTechs = []) {
  if (!Array.isArray(selectedTechs) || selectedTechs.length < 2) return []

  const suggestedIds = new Set(suggestedTechs.map((s) => s.id))
  const byCat = {}
  for (const tech of selectedTechs) {
    const cat = (tech.category || 'otro').toLowerCase()
    if (!byCat[cat]) byCat[cat] = []
    byCat[cat].push(tech)
  }

  const pickPreferred = (list) => list.find((t) => suggestedIds.has(t.id)) ?? list[0]
  const warnings = []

  // 1. Multiples frameworks frontend (ej. React + Vue.js)
  const frontends = byCat.frontend ?? []
  if (frontends.length > 1) {
    const keep = pickPreferred(frontends)
    warnings.push({
      id: 'dup-frontend',
      category: 'frontend',
      categoryLabel: CATEGORY_LABELS.frontend,
      severity: 'high',
      techs: frontends,
      keep,
      title: `Varios frameworks de frontend (${frontends.map((t) => t.name).join(' + ')})`,
      impact: 'Ambos hacen lo mismo en la interfaz web. Mezclarlos duplica componentes, aumenta el peso de la página, complica el estado/rutas y eleva el costo y tiempo de desarrollo.',
      recommendation: `Se recomienda conservar solo uno (por ejemplo, ${keep.name}), salvo que vayas a construir dos interfaces independientes.`,
    })
  }

  // 2. Multiples motores backend (ej. Laravel + Node.js + Python)
  const backends = byCat.backend ?? []
  if (backends.length > 1) {
    const keep = pickPreferred(backends)
    warnings.push({
      id: 'dup-backend',
      category: 'backend',
      categoryLabel: CATEGORY_LABELS.backend,
      severity: 'high',
      techs: backends,
      keep,
      title: `Múltiples tecnologías de backend (${backends.map((t) => t.name).join(' + ')})`,
      impact: 'Elegir más de un backend implica mantener varios servidores, APIs, autenticación y despliegues separados, lo que aumenta la complejidad técnica, el costo y el mantenimiento.',
      recommendation: `Elige un solo backend principal (como ${keep.name}), a menos que realmente requieras arquitectura de microservicios.`,
    })
  }

  // 3. Multiples frameworks moviles (ej. Flutter + React Native)
  const mobiles = [...(byCat['móvil'] ?? []), ...(byCat.movil ?? [])]
  if (mobiles.length > 1) {
    const keep = pickPreferred(mobiles)
    warnings.push({
      id: 'dup-mobile',
      category: 'móvil',
      categoryLabel: CATEGORY_LABELS['móvil'],
      severity: 'high',
      techs: mobiles,
      keep,
      title: `Dos frameworks móviles con la misma función (${mobiles.map((t) => t.name).join(' + ')})`,
      impact: 'Tanto Flutter como React Native compilan para Android e iOS. Usar ambos obligaría a programar y mantener la misma app móvil dos veces en lenguajes distintos.',
      recommendation: `Selecciona únicamente un framework móvil (por ejemplo, ${keep.name}).`,
    })
  }

  // 4. Multiples bases de datos
  const dbs = byCat.bd ?? []
  if (dbs.length > 1) {
    const rels = dbs.filter((t) => RELATIONAL_DBS.has(t.name))
    const keep = pickPreferred(dbs)
    if (rels.length > 1) {
      warnings.push({
        id: 'dup-db-sql',
        category: 'bd',
        categoryLabel: CATEGORY_LABELS.bd,
        severity: 'high',
        techs: dbs,
        keep,
        title: `Bases de datos relacionales redundantes (${dbs.map((t) => t.name).join(' + ')})`,
        impact: 'MariaDB y PostgreSQL cumplen el mismo rol relacional (SQL). Mantener ambas duplica migraciones, infraestructura, respaldos y sincronización sin beneficio real.',
        recommendation: `Quédate con una sola base de datos relacional (por ejemplo, ${keep.name}).`,
      })
    } else {
      warnings.push({
        id: 'dup-db-hybrid',
        category: 'bd',
        categoryLabel: CATEGORY_LABELS.bd,
        severity: 'medium',
        techs: dbs,
        keep,
        title: `Combinación de múltiples bases de datos (${dbs.map((t) => t.name).join(' + ')})`,
        impact: 'Combinar una base SQL con una NoSQL complica la consistencia de datos, las copias de seguridad y las consultas entre módulos.',
        recommendation: `Confirma si realmente necesitas ambas o simplifica usando solo ${keep.name}.`,
      })
    }
  }

  // 5. Desajuste opcional: tecnologias moviles en proyecto puramente web/API
  if (mobiles.length > 0 && softwareType && ['Sitio web', 'API / Backend'].includes(softwareType)) {
    warnings.push({
      id: 'mismatch-mobile',
      category: 'móvil',
      categoryLabel: 'Alcance del proyecto',
      severity: 'medium',
      techs: mobiles,
      keep: null,
      title: `Tecnología móvil en un proyecto «${softwareType}» (${mobiles.map((t) => t.name).join(', ')})`,
      impact: 'Agregar desarrollo móvil a un proyecto pensado como web o API amplía considerablemente el alcance, las pruebas y el costo de la cotización.',
      recommendation: 'Si no necesitas una app instalable en celular, puedes quitar las tecnologías móviles.',
    })
  }

  return warnings
}
