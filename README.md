# CostaNorte — Sistema de gestión de proyectos

Aplicación web para administrar proyectos, clientes, presupuestos, pagos y seguimiento de trabajos desde una plataforma centralizada.

## Tecnologías

### Frontend
- React 19
- Vite 8
- React Router 7
- JavaScript

### Backend
- PHP 8.3
- Laravel 13
- Laravel Sanctum
- MariaDB 11

### Infraestructura
- Docker y Docker Compose
- Nginx
- phpMyAdmin
- GitHub Actions
- GitHub Pages (publicación del frontend)

## Estructura del proyecto

```text
Pruebas-CostaNorte/
├── .github/
│   └── workflows/
│       └── deploy.yml
├── backend/
│   ├── app/
│   ├── database/
│   ├── routes/
│   └── ...
├── frontend/
│   ├── public/
│   └── src/
│       ├── components/
│       ├── context/
│       ├── hooks/
│       └── pages/
├── docker/
│   ├── nginx/
│   └── php/
├── migrations/
├── seeders/
├── docker-compose.yml
└── README.md
```

## Ejecución local

### Requisitos
- Docker
- Docker Compose
- Git

### 1. Clonar el repositorio

```bash
git clone https://github.com/cassettroot/Pruebas-CostaNorte.git
cd Pruebas-CostaNorte
```

### 2. Configurar variables de entorno

```bash
cp .env.example .env
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env
```

Configurar las variables de conexión a MariaDB en `backend/.env`:

```env
DB_CONNECTION=mariadb
DB_HOST=db
DB_PORT=3306
DB_DATABASE=proyecto
DB_USERNAME=proyecto
DB_PASSWORD=secret
```

Los valores anteriores son ejemplos para desarrollo local. Deben sustituirse por credenciales seguras en cualquier entorno de producción.

### 3. Instalar dependencias y levantar los servicios

```bash
docker compose up -d --build
```

Instalar dependencias de Laravel:

```bash
docker compose exec backend composer install
```

Generar la clave de la aplicación:

```bash
docker compose exec backend php artisan key:generate
```

Ejecutar migraciones y seeders:

```bash
docker compose exec backend php artisan migrate --seed
```

### 4. Direcciones locales

| Servicio | Dirección |
|---|---|
| Frontend | http://localhost:5173 |
| API Laravel | http://localhost:8000 |
| phpMyAdmin | http://localhost:8080 |
| MariaDB | localhost:3307 |

## Publicación

El frontend está configurado para GitHub Pages.

Dirección del proyecto:

https://cassettroot.github.io/Pruebas-CostaNorte/

El despliegue se realiza mediante GitHub Actions al actualizar la rama `main`.

**Importante:** GitHub Pages aloja únicamente archivos estáticos. El backend Laravel y la base de datos MariaDB requieren un servicio de alojamiento independiente. Para utilizar las funciones que dependen de la API, se debe configurar `VITE_API_URL` con la dirección del backend publicado y volver a compilar el frontend.

## Seguridad

- Los archivos `.env` reales no deben subirse al repositorio.
- Los archivos `.env.example` contienen únicamente valores de referencia.
- No utilizar credenciales de desarrollo en producción.
- Proteger las credenciales y configuraciones del servidor.
- No exponer phpMyAdmin ni la base de datos públicamente sin medidas de seguridad.

## Estado del proyecto

Proyecto de desarrollo académico de Ingeniería en Sistemas Computacionales.

