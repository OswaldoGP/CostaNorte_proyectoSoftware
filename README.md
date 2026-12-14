# Parte 3: Proyectos y estados (RN05-RN09)

Se copia ENCIMA del proyecto (igual que la Parte 2). No hay migraciones nuevas ni paquetes nuevos.
Reemplaza: Project.php, ProjectPolicy.php, ProjectController.php, routes/api.php (backend)
y utils.js, App.jsx, ProjectList.jsx, ClientDashboard.jsx, ManagerDashboard.jsx (frontend).

## Pasos (desde la raiz del proyecto)

1. Backend
   cp -r parte3/backend/. backend/
   docker compose exec backend php artisan db:seed --class=TechnologySeeder

2. Frontend
   cp -r parte3/frontend/src/. frontend/src/

3. Si el backend cachea rutas: docker compose exec backend php artisan optimize:clear

## Que hace

- RN05: POST /api/projects exige tipo de software, tecnologias, estimado, contacto y divisa (+ descripcion de la necesidad).
- RN06: GET /api/technologies/suggest?software_type=... devuelve tecnologias con justificacion.
  Al guardar, las sugeridas quedan marcadas (is_suggested) y el cliente puede quitar o agregar otras.
- RN07: PATCH /api/projects/{id}/currency cambia la divisa y registra de -> a en auditoria.
- RN08: filtros (pais, tecnologia, estado, divisa, estimado) en GET /api/projects y
  GET /api/gestor/projects/summary para el panel "Resumen".
- RN09: enum ProjectStatus + ProjectStatusService: solo permite el siguiente estado valido, sin saltos.
  El gestor solo puede cambiar a mano "Requiere informacion"; los demas estados los asignaran
  la cotizacion, los pagos y el desarrollo (Partes 4 y 5).
- Flujo de los diagramas: el gestor pide informacion -> estado "Requiere informacion" -> el cliente edita
  -> vuelve a "Solicitado".
- Editar datos de la solicitud solo se puede antes de cotizar (Solicitado / Requiere informacion).

## Pruebas rapidas con curl (TOKEN = token del cliente; GTOKEN = token del gestor)

# Sugerencias
curl -s "localhost:8000/api/technologies/suggest?software_type=Tienda%20en%20l%C3%ADnea" -H 'Accept: application/json' -H "Authorization: Bearer TOKEN"

# Crear proyecto
curl -s -X POST localhost:8000/api/projects -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer TOKEN" \
  -d '{"name":"Tienda de Ana","software_type":"Tienda en línea","description":"Catálogo y carrito de compras","country":"México","currency_id":1,"client_estimate":50000,"technology_ids":[1,3,8],"contact_name":"Ana","contact_email":"ana@test.com","contact_phone":"5511111111"}'

# Pedir informacion (gestor) y comprobar que un estado no se puede saltar
curl -s -X POST localhost:8000/api/gestor/projects/1/status -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer GTOKEN" \
  -d '{"status":"requiere_informacion","note":"¿Cuántos usuarios esperas?"}'
curl -s -X POST localhost:8000/api/gestor/projects/1/status -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer GTOKEN" \
  -d '{"status":"entregado"}'      # -> 422

# Cambiar divisa
curl -s -X PATCH localhost:8000/api/projects/1/currency -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer TOKEN" -d '{"currency_id":2}'

# Verificar la auditoria
docker compose exec backend php artisan tinker
>>> DB::table('audit_logs')->orderByDesc('id')->limit(5)->get(['action','project_id','details']);
