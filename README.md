# Mapa Web Inteligente del Campus UTA

Sistema de navegación peatonal para el campus de la Universidad de Tarapacá.
Ingeniería de Software 2 · Aplicación Práctica Final 2026.

## Requisitos
PHP 8.2+, Composer, Node.js LTS, Python 3.11+, MySQL (XAMPP).

## Puesta en marcha
1. `cd web && composer install`
2. `copy .env.example .env` y ajustar las credenciales de MySQL
3. `php artisan key:generate`
4. Crear las bases `campus_uta` y `campus_uta_test` (utf8mb4_unicode_ci)
5. `php artisan migrate --seed`
6. `php artisan storage:link`
7. `php artisan serve`

## Estructura
- `web/`: Laravel (backend, panel admin, mapa)
- `nlu-service/`: microservicio de PLN (FastAPI)
- `e2e/`: pruebas Playwright
- `docs/`: documentación
- `scripts/`: utilidades de arranque

## Flujo de trabajo
Ramas: `main` ← `develop` ← `feature/<hu>-descripcion`.
Commits semánticos: `feat:`, `fix:`, `test:`, `docs:`, `chore:`.
Todo PR lo revisa una persona de otra área.