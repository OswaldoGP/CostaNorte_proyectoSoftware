# Parte 2: Usuarios, roles y acceso (RN01-RN04)

Esta carpeta se copia ENCIMA de tu proyecto (respeta rutas: backend/ y frontend/).
Ejecuta los comandos desde la raiz de tu proyecto (donde esta docker-compose.yml)
y deja esta carpeta "parte2" ahi mismo.

## Backend (Laravel + Sanctum)

1. Instalar la API con Sanctum (crea routes/api.php y la migracion de tokens):
   docker compose exec backend php artisan install:api --no-interaction

2. Copiar los archivos (esto reemplaza app/Models/User.php y routes/api.php):
   cp -r parte2/backend/. backend/

3. Migrar:
   docker compose exec backend php artisan migrate

## Frontend (React)

1. Dependencia nueva:
   docker compose exec frontend npm install react-router-dom

2. Copiar archivos y variables:
   cp -r parte2/frontend/src/. frontend/src/
   cp parte2/frontend/.env.example frontend/.env
   rm -f frontend/src/App.css      (ya no se usa)

3. Abrir http://localhost:5173 (si no recarga: docker compose restart frontend)

## Probar con curl

# Registro (RN02)
curl -s -X POST localhost:8000/api/register -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"name":"Ana","phone":"5511111111","email":"ana@test.com","password":"12345678","password_confirmation":"12345678"}'

# Repite el mismo comando -> 422 "Ese correo ya esta registrado."

# Login del gestor y listado de clientes (RN01)
curl -s -X POST localhost:8000/api/login -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"gestor@example.com","password":"password"}'
curl -s localhost:8000/api/gestor/clients -H 'Accept: application/json' -H "Authorization: Bearer TOKEN"
# Con el token de Ana ese mismo endpoint responde 403.

## Probar el aislamiento (RN04)

1. Registra dos clientes (Ana y Luis) desde la web.
2. Crea un proyecto de Ana desde tinker (el CRUD llega en la Parte 3):
   docker compose exec backend php artisan tinker
   >>> $ana = App\Models\User::where('email','ana@test.com')->first();
   >>> App\Models\Project::create(['user_id'=>$ana->id,'created_by'=>$ana->id,'name'=>'Tienda en linea','software_type'=>'Web','country'=>'Mexico','currency_id'=>1,'contact_name'=>'Ana','contact_email'=>'ana@test.com','contact_phone'=>'5511111111']);
3. Ana ve el proyecto en /panel. Luis ve la lista vacia y GET /api/projects/1 con su token da 404.
   El gestor lo ve en /gestor.

## Registro asistido (RN03)

Entra como gestor@example.com / password -> pestana "Clientes" -> "Registrar cliente".
Queda en audit_logs como usuario.creado_por_gestor. Ese cliente no tiene contrasena,
asi que aun no puede iniciar sesion.

## Nota de seguridad
El token se guarda en localStorage (simple para el proyecto escolar). En produccion conviene
restringir CORS (config/cors.php) al dominio del frontend.
