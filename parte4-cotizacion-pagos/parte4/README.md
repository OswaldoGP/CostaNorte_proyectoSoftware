# Parte 4: Cotizacion, divisas y pagos

Se copia ENCIMA del proyecto. No hay migraciones nuevas ni paquetes nuevos.
Reemplaza: ProjectController.php, CatalogController.php, routes/api.php, ProjectDetail.jsx,
ManagerDashboard.jsx y useCatalogs.js (los demas archivos son nuevos).

## Comandos (desde la raiz del proyecto)

cp -r parte4/backend/. backend/
docker compose exec backend php artisan db:seed --class=CurrencySeeder
docker compose exec backend php artisan optimize:clear
cp -r parte4/frontend/src/. frontend/src/

## Flujo para probarlo en la web

1. Gestor (gestor@example.com / password) -> pestana "Divisas": revisa las tasas (USD y EUR traen
   tasas de ejemplo; CAD, COP, ARS, CLP y PEN no tienen hasta que las configures).
2. Cliente: solicita un proyecto (divisa MXN o USD).
3. Gestor: abre el proyecto -> "Cotizar proyecto": precio base en MXN, extras con justificacion,
   "Calcular" y "Registrar cotizacion oficial". El estado pasa a Cotizado.
4. Cliente: ve el desglose y los extras justificados -> "Aceptar cotizacion" (o "Rechazar").
5. Gestor: en "Costos y pagos" registra el anticipo -> estado "Anticipo recibido".
   (Si el cliente rechazo: puede hacer una nueva cotizacion con motivo, o "Cerrar proyecto como rechazado".)
6. Cliente o gestor: "Precios por pais" muestra el desglose en la divisa de otro pais.

## Probar el pago final (el flujo de etapas llega en la Parte 5)

docker compose exec backend php artisan tinker
>>> App\Models\Project::find(1)->update(['status' => 'pendiente_pago']);
Luego, como gestor, registra el pago final desde el detalle del proyecto.
Si el monto cubre el saldo, el proyecto pasa a "Pagado".

## Ver la auditoria de conversiones (RN25)
>>> DB::table('audit_logs')->whereIn('action', ['divisa.conversion','divisa.tasa_configurada','cotizacion.creada'])->orderBy('id')->get(['action','user_id','details','created_at']);

## Formula (RN12)
Total = (Precio base + Extras) x Tipo de cambio x 1.16
Ejemplo: base 10,000 MXN + 10% extra = 11,000 MXN; tasa USD 0.055 -> 605.00; IVA 96.80; total 701.80 USD.
