# Mapa Web Inteligente del Campus UTA

Sistema de navegación peatonal para el campus de la Universidad de Tarapacá.
Ingeniería de Software 2 · Aplicación Práctica Final 2026.

## Cómo funciona la navegación

- El campus se modela como un **grafo peatonal exterior**: veredas, cruces, hitos y la **entrada de cada edificio**.
- Una ruta siempre termina en la **entrada** de un edificio. El interior no es un grafo (sería inexacto): al llegar se ofrece **"Ver detalle"**, que abre un **plano** del piso con las salas y las escaleras.
- El administrador puede bloquear tramos y publicar avisos; la siguiente ruta lo respeta sin reiniciar nada.

## Stack

Laravel (PHP) con Blade · MySQL (XAMPP) · Leaflet · pruebas con PHPUnit, Node y Playwright.

## Requisitos

PHP 8.2+, Composer, Node.js LTS y MySQL (XAMPP).

## Puesta en marcha

```
git clone https://github.com/Adsmi12/ICCI-Map.git
cd ICCI-Map
composer install
npm install
copy .env.example .env
php artisan key:generate
```

1. En phpMyAdmin crea las bases `campus_uta` y `campus_uta_test`, ambas con cotejamiento `utf8mb4_unicode_ci`.
2. En `.env` configura MySQL: `DB_CONNECTION=mysql`, `DB_DATABASE=campus_uta`, `DB_USERNAME=root`.
3. Crea las tablas y carga datos de ejemplo:

```
php artisan migrate:fresh --seed --seeder=GrafoJugueteSeeder
```

4. Levanta la aplicación, en dos terminales:

```
npm run dev
php artisan serve
```

La aplicación queda en `http://127.0.0.1:8000`. La página `/pruebas/ruta` (solo en entorno local) permite probar rutas y ubicación sin depender del mapa principal.

> `migrate:fresh` borra todas las tablas de la base. Úsalo solo en desarrollo.

## Datos del campus

| Acción | Comando |
|---|---|
| Datos de ejemplo (2 edificios, 12 nodos, 13 tramos ficticios) | `php artisan db:seed --class=GrafoJugueteSeeder` |
| Tipos de lugar (colores e íconos) | `php artisan db:seed --class=PlaceTypesSeeder` |
| Campus real (nodos y tramos levantados en terreno) | `php artisan campus:importar` |

`campus:importar` lee `database/data/nodos.geojson` y `database/data/tramos.csv` (se pueden indicar otras rutas con `--nodos=` y `--tramos=`). Es repetible: no duplica datos ni reactiva tramos bloqueados. Los **edificios deben existir antes** de importar, porque cada nodo de entrada (`entrance_of`) apunta a uno. Los archivos de ejemplo están en `database/data/ejemplo/`.

## Pruebas

```
php artisan test
node --test tests/js/ruta.test.mjs tests/js/ubicacion.test.mjs
npx playwright test
```

`php artisan test` usa la base `campus_uta_test` (ver `phpunit.xml`). Las pruebas de Playwright requieren el servidor activo y el grafo de ejemplo cargado.

## API

| Método | Ruta | Para qué |
|---|---|---|
| POST | `/api/ruta` | Calcula la ruta a un edificio, sala o punto |
| POST | `/api/ubicacion/resolver` | Convierte una lectura de GPS en el nodo de origen |
| GET | `/api/origenes` | Lugares para elegir "Estoy en…" |
| GET | `/api/grafo` | Nodos, tramos, edificios y salas para dibujar el grafo |

Todas responden con el formato `{ok, data, error}`.

## Estructura

| Carpeta | Contenido |
|---|---|
| `app/Services/Routing/` | Grafo, caché y algoritmo de rutas (Dijkstra) |
| `app/Services/Ubicacion/` | Resolución de la ubicación de origen |
| `app/Services/Campus/` | Importador de nodos y tramos |
| `routes/api/` | Rutas de la API, **un archivo por módulo** (`routes/api.php` las carga todas) |
| `resources/js/` | Lógica del navegador: `ruta/`, `ubicacion/`, `pruebas/` |
| `database/` | Migraciones, seeders y datos de ejemplo |
| `tests/` | PHPUnit (`Unit`, `Feature`) y pruebas JS (`js`) |
| `e2e/` | Pruebas de extremo a extremo con Playwright |
| `docs/` | Documentación y trazabilidad |

## Reglas del equipo

- Ramas: `main` ← `develop` ← `feature/*`. Commits semánticos (`feat:`, `fix:`, `test:`, `docs:`, `chore:`).
- Todo cambio entra por Pull Request revisado por otra persona.
- Para activar o desactivar un tramo usar siempre `$edge->update([...])`, nunca `Edge::where(...)->update()`: este último no limpia la caché del grafo.
- Cada módulo agrega sus rutas de API en su propio archivo dentro de `routes/api/`.

## Documentación

- [Trazabilidad de rutas y ubicación](docs/trazabilidad-rutas-ubicacion.md)