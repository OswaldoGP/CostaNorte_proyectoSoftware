# Parte 5: Desarrollo por etapas, comentarios, entrega y vista publica

Se copia ENCIMA del proyecto. Incluye 1 migracion nueva; no hay paquetes nuevos.
Reemplaza: routes/api.php, App.jsx, Layout.jsx y ProjectDetail.jsx.

## Comandos (desde la raiz del proyecto)

cp -r parte5/backend/. backend/
docker compose exec backend php artisan migrate
docker compose exec backend php artisan optimize:clear
cp -r parte5/frontend/src/. frontend/src/

## Flujo completo para probar en la web

1. (Partes 1-4) Proyecto cotizado, aceptado y con anticipo registrado -> estado "Anticipo recibido".
2. Gestor: panel "Desarrollo" -> "Organizar etapas" (puedes usar las sugeridas) -> el proyecto pasa a "En desarrollo".
3. Gestor: actualiza cada etapa (estado, avance, nota). El cliente ve el avance pero no puede editarlo.
   Si surge trabajo no previsto: "Costos extra durante el desarrollo" (porcentaje + justificacion).
4. Con todas las etapas completas: "Revision de calidad". Con observaciones se registran como mensaje y
   puedes reabrir etapas; si cumple, "solicitar pago final" -> estado "Pendiente de pago".
5. Gestor: "Costos y pagos" -> registra el pago final. Al cubrir el total -> "Pagado".
6. Gestor: "Entregar proyecto" (puede incluir la URL https de una demo) -> "Entregado".
7. Cliente: "Vitrina publica" -> escribe una descripcion -> "Publicar proyecto".
8. Cualquier visitante: http://localhost:5173/vitrina

## Reglas cubiertas
RN17 sin anticipo no hay etapas ni desarrollo | RN18 pago final solo con todas las etapas completas
RN19 Entregado solo despues de Pagado | RN21 solo el gestor actualiza etapas | RN22 el cliente solo consulta
RN23 extras con justificacion (suman al total con la tasa e IVA de la cotizacion)
RN28 solo el cliente publica y solo si esta Entregado | RN29 la vista publica no muestra codigo, costos ni contacto

## Verificar que lo privado no se filtra a la vista publica
curl -s localhost:8000/api/public/projects/1      # solo nombre, tipo, pais, resumen, tecnologias y preview_url
Un proyecto no publicado (o no entregado) responde 404.

## Auditoria de esta parte
docker compose exec backend php artisan tinker
>>> DB::table('audit_logs')->where('action','like','etapa%')->orWhere('action','like','calidad%')->orWhere('action','like','proyecto.%')->orderBy('id')->get(['action','user_id','project_id','created_at']);
