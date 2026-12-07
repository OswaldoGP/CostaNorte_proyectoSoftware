# Parte 1: Entorno Docker + Base de datos

Stack: React (Vite) + Laravel (PHP 8.3) + MariaDB 11 + Docker Compose.

## Estructura final
proyecto/
  docker-compose.yml
  .env                 (copia de .env.example)
  docker/php/Dockerfile
  docker/nginx/default.conf
  backend/             (Laravel)
  frontend/            (React + Vite)

## Pasos

1. Preparar variables y carpetas
   cp .env.example .env
   mkdir backend frontend
   (en Linux/Mac: export UID GID antes, o deja 1000 por defecto)

2. Construir la imagen de PHP
   docker compose build backend

3. Crear el proyecto Laravel (la carpeta backend debe estar vacia)
   docker compose run --rm --no-deps backend composer create-project laravel/laravel .

4. Conectar Laravel a MariaDB: en backend/.env reemplaza el bloque DB_* por:
   DB_CONNECTION=mariadb
   DB_HOST=db
   DB_PORT=3306
   DB_DATABASE=proyecto
   DB_USERNAME=proyecto
   DB_PASSWORD=secret

5. Copiar migraciones y seeder
   cp migrations/*.php backend/database/migrations/
   cp seeders/DatabaseSeeder.php backend/database/seeders/DatabaseSeeder.php

6. Crear el proyecto React
   docker compose run --rm --no-deps frontend sh -c "npx --yes create-vite@latest . --template react"

7. Levantar todo
   docker compose up -d

8. Migrar y sembrar datos
   docker compose exec backend php artisan migrate --seed

## URLs
- API Laravel:  http://localhost:8000
- React:        http://localhost:5173
- phpMyAdmin:   http://localhost:8080  (usuario: proyecto / secret)

## Comprobar que funciona
docker compose exec backend php artisan migrate:status
Debes ver las 14 migraciones nuevas en "Ran". Usuario demo: gestor@example.com / password

## Probar la inmutabilidad de auditoria (RN30)
docker compose exec backend php artisan tinker
>>> DB::table('audit_logs')->insert(['action'=>'prueba']);
>>> DB::table('audit_logs')->update(['action'=>'x']);   // debe fallar
