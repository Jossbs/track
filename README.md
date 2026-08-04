# T.R.A.C.K. (Tablero Reactivo de Administración y Control Kanban)

T.R.A.C.K. es un sistema de gestión de tareas diseñado para la gestión de tareas en procesos de desarrollo y gestión de software.

## Arquitectura (Monorepo)
Este proyecto utiliza una arquitectura API-Driven separada lógicamente en este monorepo:

- **Backend (`/api`):** Laravel 13 y PostgreSQL.
- **Frontend (`/client`):** React, Vite, Tailwind CSS y Shadcn UI.

## Infraestructura y Despliegue
- API hospedada en: Render / Railway
- Cliente hospedado en: Netlify

## Desarrollo local

Requisitos: PHP 8.3+, Composer, Node.js y Docker Compose.

```bash
docker compose up -d db
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

La base local queda disponible en `127.0.0.1:5432` con la configuración de
desarrollo incluida en `api/.env.example`. Para detener el servicio:

```bash
docker compose stop db
```

Si el puerto `5432` ya está ocupado, levanta PostgreSQL en otro puerto y usa
el mismo valor en `api/.env`:

```bash
TRACK_DB_PORT=55432 docker compose up -d db
# En api/.env: DB_PORT=55432
```
