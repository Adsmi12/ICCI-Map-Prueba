# Mapa Web Inteligente del Campus UTA

Sistema de navegación peatonal inteligente para el campus de la Universidad de Tarapacá.
Ingeniería de Software 2 · Aplicación Práctica Final 2026 · Departamento de Ingeniería en Computación e Informática.

## Stack

- Laravel (PHP) con Blade
- MySQL (XAMPP)
- Leaflet.js

## Requisitos

- PHP 8.2 o superior
- Composer
- Node.js LTS
- MySQL (XAMPP)

## Puesta en marcha

1. Clonar el repositorio:
   ```
   git clone https://github.com/Adsmi12/Proyecto-ICCI-Map.git
   cd Proyecto-ICCI-Map
   ```
2. Instalar dependencias:
   ```
   composer install
   npm install
   ```
3. Configurar el entorno:
   ```
   copy .env.example .env
   php artisan key:generate
   ```
4. Crear en phpMyAdmin la base `campus_uta` (cotejamiento `utf8mb4_unicode_ci`) y ajustar en `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=campus_uta
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Migrar y levantar:
   ```
   php artisan migrate
   php artisan storage:link
   npm run dev
   php artisan serve
   ```

La aplicación queda en `http://127.0.0.1:8000`.

## Flujo de trabajo

- Ramas: `main` (estable) ← `develop` ← `feature/<descripcion>`.
- Commits semánticos: `feat:`, `fix:`, `test:`, `docs:`, `chore:`.
- Todo cambio entra por Pull Request revisado por otro integrante.

## Equipo

Ingeniería de Software 2, Universidad de Tarapacá, 2026.