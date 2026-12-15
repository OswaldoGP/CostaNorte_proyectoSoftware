# Despliegue con Docker (produccion)

Requisitos: un servidor con Docker y Docker Compose. Todos los comandos se ejecutan en la raiz del proyecto.

## 0) Copiar los archivos de la Parte 6
cp -r parte6/docker/. docker/
cp -r parte6/deploy/. .

## 1) Variables
cp .env.production.example .env.production
nano .env.production        # cambia contrasenas y APP_URL

## 2) Construir las imagenes
docker compose --env-file .env.production -f docker-compose.prod.yml build

## 3) Generar la clave de la aplicacion y pegarla en APP_KEY
docker compose --env-file .env.production -f docker-compose.prod.yml run --rm --no-deps \
  -e RUN_MIGRATIONS=false -e CACHE_CONFIG=false backend php artisan key:generate --show

## 4) Levantar (migra la BD al arrancar)
docker compose --env-file .env.production -f docker-compose.prod.yml up -d

## 5) Datos base (roles, divisas, tecnologias) y el primer gestor
docker compose --env-file .env.production -f docker-compose.prod.yml exec backend php artisan db:seed --class=ProductionSeeder --force
docker compose --env-file .env.production -f docker-compose.prod.yml exec backend php artisan gestor:create correo@dominio.com "Nombre del gestor"
(pide la contrasena, minimo 12 caracteres; no se crean usuarios de demostracion)

## 6) Entrar
http://IP-DEL-SERVIDOR  ->  iniciar sesion como gestor -> pestana "Divisas": configura las tasas.

## HTTPS (obligatorio en produccion real)
La sesion usa tokens en cabeceras: sin HTTPS viajan en claro. Pon delante un proxy con certificado
(Caddy, Traefik, o nginx + certbot) apuntando al puerto de WEB_PORT.

## Operacion
# Logs
docker compose --env-file .env.production -f docker-compose.prod.yml logs -f backend scheduler
# Generar un reporte de auditoria ahora
docker compose --env-file .env.production -f docker-compose.prod.yml exec backend php artisan reports:generate --force
# Respaldo de la base de datos
docker compose --env-file .env.production -f docker-compose.prod.yml exec db sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' > respaldo-$(date +%F).sql
# Actualizar a una version nueva
git pull && docker compose --env-file .env.production -f docker-compose.prod.yml build && \
docker compose --env-file .env.production -f docker-compose.prod.yml up -d
