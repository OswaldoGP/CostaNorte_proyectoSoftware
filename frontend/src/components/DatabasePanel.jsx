import { useCallback, useEffect, useRef, useState } from 'react'
import { api, apiDownload, apiUpload } from '../api'
import { clearCatalogsCache } from '../hooks/useCatalogs'
import { useLiveRefresh } from '../hooks/useLiveRefresh'
import '../database.css'

function formatBytes(bytes) {
  if (!bytes) return '0 B'
  const units = ['B', 'KB', 'MB', 'GB']
  let i = 0
  let v = Number(bytes)
  while (v >= 1024 && i < units.length - 1) {
    v /= 1024
    i++
  }
  return `${v.toFixed(i === 0 ? 0 : 1)} ${units[i]}`
}

export default function DatabasePanel() {
  const [summary, setSummary] = useState(null)
  const [loadError, setLoadError] = useState('')
  const [refreshing, setRefreshing] = useState(false)

  // Estado de exportacion
  const [exportFormat, setExportFormat] = useState('sql')
  const [includeSystem, setIncludeSystem] = useState(false)
  const [exporting, setExporting] = useState(false)
  const [exportMsg, setExportMsg] = useState(null)

  // Estado de importacion
  const [file, setFile] = useState(null)
  const [dragging, setDragging] = useState(false)
  const [confirmed, setConfirmed] = useState(false)
  const [importing, setImporting] = useState(false)
  const [importMsg, setImportMsg] = useState(null)
  const fileInputRef = useRef(null)

  // Filtro de tabla
  const [tableFilter, setTableFilter] = useState('app')

  const loadSummary = useCallback(() => {
    return api('/gestor/database/summary')
      .then((data) => {
        setSummary(data)
        setLoadError('')
      })
      .catch((e) => setLoadError(e.message))
  }, [])

  const handleRefresh = async () => {
    setRefreshing(true)
    await loadSummary()
    setRefreshing(false)
  }

  useEffect(() => {
    loadSummary()
  }, [loadSummary])

  useLiveRefresh(loadSummary, { interval: 8000, enabled: !importing && !exporting })

  const handleExport = async (formatOverride, includeSystemOverride) => {
    const fmt = formatOverride ?? exportFormat
    const sys = includeSystemOverride ?? includeSystem
    setExporting(true)
    setExportMsg(null)
    try {
      const stamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19)
      const params = new URLSearchParams({ format: fmt, include_system: sys ? '1' : '0' })
      const { filename, size } = await apiDownload(
        `/gestor/database/export?${params}`,
        `costanorte_bd_${stamp}.${fmt}`
      )
      setExportMsg({ type: 'ok', text: `Respaldo descargado: ${filename} (${formatBytes(size)}).` })
      loadSummary()
    } catch (e) {
      setExportMsg({ type: 'error', text: e.message })
    } finally {
      setExporting(false)
    }
  }

  const pickFile = (picked) => {
    setImportMsg(null)
    if (!picked) return
    const ext = picked.name.split('.').pop()?.toLowerCase()
    if (ext !== 'sql' && ext !== 'json') {
      setFile(null)
      setImportMsg({ type: 'error', text: 'Solo se admiten archivos .sql o .json.' })
      return
    }
    setFile(picked)
  }

  const handleDrop = (e) => {
    e.preventDefault()
    setDragging(false)
    pickFile(e.dataTransfer.files?.[0])
  }

  const handleImport = async (e) => {
    e.preventDefault()
    if (!file || !confirmed) return

    setImporting(true)
    setImportMsg(null)
    try {
      const fd = new FormData()
      fd.append('file', file)
      const res = await apiUpload('/gestor/database/import', fd)
      const r = res.result ?? {}
      const detail = r.format === 'json'
        ? `${r.tables_restored} tablas y ${r.rows_restored} registros restaurados.`
        : `${r.statements_executed} sentencias SQL ejecutadas.`
      setImportMsg({ type: 'ok', text: `${res.message} ${detail}` })
      setFile(null)
      setConfirmed(false)
      if (fileInputRef.current) fileInputRef.current.value = ''
      clearCatalogsCache()
      if (res.summary) setSummary(res.summary)
      else loadSummary()
    } catch (err) {
      setImportMsg({ type: 'error', text: Object.values(err.errors ?? {})[0]?.[0] ?? err.message })
    } finally {
      setImporting(false)
    }
  }

  const visibleTables = summary?.tables.filter((t) => {
    if (tableFilter === 'app') return !t.is_system
    if (tableFilter === 'system') return t.is_system
    return true
  }) ?? []

  const appTablesCount = summary?.tables.filter((t) => !t.is_system).length ?? 0
  const fileExt = file?.name.split('.').pop()?.toUpperCase()

  return (
    <div className="db-stack">
      {loadError && <p className="error">{loadError}</p>}

      {summary && (
        <div className="db-stats">
          <div className="card">
            <strong className="db-mono">{summary.database}</strong>
            <span>Base de datos ({summary.driver})</span>
          </div>
          <div className="card">
            <strong>{appTablesCount} / {summary.tables_count}</strong>
            <span>Tablas de aplicación / totales</span>
          </div>
          <div className="card">
            <strong>{summary.total_rows.toLocaleString('es-MX')}</strong>
            <span>Registros totales</span>
          </div>
          <div className="card">
            <strong>{formatBytes(summary.total_size_bytes)}</strong>
            <span>Tamaño estimado</span>
          </div>
        </div>
      )}

      <div className="db-grid">
        {/* Exportar */}
        <section className="card db-card">
          <h2>Exportar base de datos</h2>
          <p className="hint">
            Descarga una copia de respaldo de la base de datos para archivarla, migrarla o restaurarla después.
          </p>

          <div className="db-formats" role="radiogroup" aria-label="Formato de exportación">
            <label className={`db-format-option ${exportFormat === 'sql' ? 'active' : ''}`}>
              <strong>
                <input
                  type="radio"
                  name="export_format"
                  value="sql"
                  checked={exportFormat === 'sql'}
                  onChange={() => setExportFormat('sql')}
                />
                SQL (.sql)
              </strong>
              <small>Estructura, datos y triggers. Compatible con MariaDB y phpMyAdmin.</small>
            </label>

            <label className={`db-format-option ${exportFormat === 'json' ? 'active' : ''}`}>
              <strong>
                <input
                  type="radio"
                  name="export_format"
                  value="json"
                  checked={exportFormat === 'json'}
                  onChange={() => setExportFormat('json')}
                />
                JSON (.json)
              </strong>
              <small>Respaldo estructurado de registros por tabla, fácil de inspeccionar.</small>
            </label>
          </div>

          <label className="db-check">
            <input
              type="checkbox"
              checked={includeSystem}
              onChange={(e) => setIncludeSystem(e.target.checked)}
            />
            <span>Incluir tablas de sistema (migraciones, sesiones, caché, colas y tokens)</span>
          </label>

          {exportMsg && (
            <p className={exportMsg.type === 'ok' ? 'ok' : 'error'} role="status">
              {exportMsg.text}
            </p>
          )}

          <div className="db-actions">
            <button
              type="button"
              className="btn"
              disabled={exporting}
              onClick={() => handleExport()}
            >
              {exporting ? 'Generando respaldo…' : `Descargar respaldo (.${exportFormat})`}
            </button>
          </div>
        </section>

        {/* Importar */}
        <form className="card db-card" onSubmit={handleImport}>
          <h2>Importar base de datos</h2>
          <div className="db-warning" role="note">
            <strong>Precaución:</strong> importar un respaldo reemplazará los datos actuales de las tablas
            incluidas en el archivo. Se recomienda descargar un respaldo antes de continuar.
          </div>

          <label
            className={`db-dropzone ${dragging ? 'dragging' : ''}`}
            onDragOver={(e) => { e.preventDefault(); setDragging(true) }}
            onDragLeave={() => setDragging(false)}
            onDrop={handleDrop}
          >
            <input
              ref={fileInputRef}
              type="file"
              accept=".sql,.json"
              onChange={(e) => pickFile(e.target.files?.[0])}
            />
            {file ? (
              <div className="db-dropzone-meta">
                <span className="chip">{fileExt}</span>
                <strong>{file.name}</strong>
                <span className="hint">({formatBytes(file.size)})</span>
              </div>
            ) : (
              <>
                <strong>Seleccionar archivo .sql o .json</strong>
                <span className="hint">Haz clic aquí o arrastra un archivo (máximo 20 MB)</span>
              </>
            )}
          </label>

          <label className="db-check">
            <input
              type="checkbox"
              checked={confirmed}
              onChange={(e) => setConfirmed(e.target.checked)}
            />
            <span>Confirmo que deseo importar este archivo y sobrescribir los datos actuales.</span>
          </label>

          {importMsg && (
            <p className={importMsg.type === 'ok' ? 'ok' : 'error'} role="status">
              {importMsg.text}
            </p>
          )}

          <div className="db-actions">
            <button
              type="submit"
              className="btn danger"
              disabled={!file || !confirmed || importing}
            >
              {importing ? 'Importando…' : 'Importar base de datos'}
            </button>
            <button
              type="button"
              className="btn ghost"
              disabled={exporting || importing}
              onClick={() => handleExport('sql', false)}
            >
              Respaldar actual primero
            </button>
          </div>
        </form>
      </div>

      {/* Tabla de resumen */}
      <section className="db-stack" style={{ gap: '.75rem' }}>
        <div className="db-table-head">
          <h2>Tablas en la base de datos</h2>
          <div className="db-filter-group">
            <button type="button" aria-pressed={tableFilter === 'app'} onClick={() => setTableFilter('app')}>
              Aplicación
            </button>
            <button type="button" aria-pressed={tableFilter === 'all'} onClick={() => setTableFilter('all')}>
              Todas
            </button>
            <button type="button" aria-pressed={tableFilter === 'system'} onClick={() => setTableFilter('system')}>
              Sistema
            </button>
            <button type="button" className="btn ghost small" disabled={refreshing} onClick={handleRefresh}>
              {refreshing ? 'Actualizando…' : 'Actualizar'}
            </button>
          </div>
        </div>

        {!summary ? (
          <p className="note">Cargando estado de la base de datos…</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Tabla</th>
                  <th>Tipo</th>
                  <th className="right">Registros</th>
                  <th className="right">Tamaño</th>
                </tr>
              </thead>
              <tbody>
                {visibleTables.map((t) => (
                  <tr key={t.name}>
                    <td className="db-mono">{t.name}</td>
                    <td>
                      <span className={`chip ${t.is_system ? '' : 's-entregado'}`}>
                        {t.is_system ? 'Sistema' : 'Aplicación'}
                      </span>
                    </td>
                    <td className="right">{t.rows.toLocaleString('es-MX')}</td>
                    <td className="right">{formatBytes(t.size_bytes)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </div>
  )
}
