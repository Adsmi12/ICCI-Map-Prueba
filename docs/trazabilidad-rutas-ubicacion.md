# Trazabilidad · Rutas, ubicación e importador

Requisito → endpoint / módulo → `data-testid` → prueba. Evidencia para el informe
(criterios de Análisis/Diseño y Gestión de Pruebas de la rúbrica).

## Decisión de diseño: grafo solo exterior; el interior es un plano

El grafo peatonal modela **únicamente el exterior** (veredas, cruces, hitos y la
**entrada** de cada edificio). El interior de los edificios **no** es un grafo,
porque sería inexacto: al llegar a un edificio se ofrece **"Ver detalle"**, que
abre un plano del piso con las salas y las escaleras dibujadas (ficha, HU-03).

Consecuencias: las rutas no cruzan pisos; el destino sala se resuelve a la
entrada de su edificio; las salas no tienen nodo (se ubican en el plano con
`plan_x` / `plan_y`); no hay selector de pisos en el mapa de rutas.

## HU-05 · Obtener una ruta

| CA | Endpoint / módulo | data-testid | Prueba |
|---|---|---|---|
| CA1 Ruta con distancia y tiempo | `POST /api/ruta` · `RouteService` · `RutaManager` | `p5-resumen`, `p5-distancia`, `p5-tiempo` | `RouteServiceTest`, `RutaApiTest`, `ruta.spec.ts` (CA1) |
| CA2 Nunca atraviesa tramos desactivados | `GraphLoader` (solo `is_active`) · `GrafoObserver` | — | `GrafoCacheTest` (desvío, aislamiento, caché, nodo inactivo) |
| CA3 *(reemplaza "cruzar pisos")* La ruta se dibuja como una línea sobre el mapa exterior | `ResultadoRuta::puntos` · `adaptadorLeaflet` | `mapa` | `RouteServiceTest` (puntos), `ruta.test.mjs` |
| CA4 Destino edificio o sala: termina en la entrada; se ofrece ver el detalle | `LugarResolver` (`entrance_node_id`) · `vistaDom` | `p5-destino`, `p5-ver-detalle`, `p5-detalle-edificio` | `RutaApiTest`, `ruta.test.mjs`, `ruta.spec.ts` (CA4) |
| CA5 "No hay ruta disponible…" | `RutaException::SIN_RUTA` (404) · `MENSAJES` | `p5-mensaje` | `RutaApiTest`, `ruta.test.mjs` |
| CA6 "Ya estás aquí" | `RutaException::YA_AQUI` | `p5-mensaje` | `RutaApiTest`, `ruta.spec.ts` (CA6) |

## HU-04 · Definir mi ubicación de origen

| CA | Endpoint / módulo | data-testid | Prueba |
|---|---|---|---|
| CA1 Geolocalización del dispositivo | `GeolocationProvider` · `POST /api/ubicacion/resolver` | `p4-usar-gps`, `p4-origen-actual` | `ubicacion.test.mjs`, `UbicacionApiTest`, `ubicacion.spec.ts` (CA1) |
| CA2 Permiso denegado → "Estoy en…" | `GET /api/origenes` · `PanelOrigen` | `p4-origen-select`, `p4-mensaje` | `UbicacionApiTest`, `ubicacion.spec.ts` (CA2) |
| CA3 Fuera del campus (> 150 m) | `NodoLocator` (`radio_campus_m`) | `p4-mensaje` | `NodoLocatorTest`, `ubicacion.spec.ts` (CA3) |
| CA4 *(reemplaza "confirmar piso")* Precisión > 30 m: se avisa que puede no ser exacto | `NodoLocator` (`requiere_confirmacion`) | `p4-mensaje` | `NodoLocatorTest`, `UbicacionApiTest`, `ubicacion.spec.ts` (CA4) |
| CA5 Dentro de un edificio: el origen es su entrada y no se mueve con el GPS | `NodoLocator` (polígono) · `OrigenManager` (`EN_EDIFICIO`) | `p4-origen-actual`, `p4-mensaje` | `NodoLocatorTest`, `UbicacionApiTest`, `ubicacion.test.mjs`, `ubicacion.spec.ts` |
| CA6 Descartar precisión > 50 m y saltos | `lecturaGps.js` · `NodoLocator` | — | `ubicacion.test.mjs`, `NodoLocatorTest` |

## HU-06 · Ver avisos en mi ruta (criterio 2)

| CA | Módulo | data-testid | Prueba |
|---|---|---|---|
| CA2 El resumen indica los avisos del camino (de un tramo o del edificio de la entrada) | `RutaAvisos` · `vistaDom` | `p6-avisos`, `p6-aviso` | `RutaApiTest` (tramo y edificio), `ruta.test.mjs` |

Los criterios 1 y 3 (mapa y vigencia visual) son de quien implemente HU-01. La
vigencia (inicio, fin, activo) ya se filtra en el servidor.

## HU-09 · Evitar escaleras (opcional)

Se aplica a las **escaleras exteriores**: la ruta usa rampas u otro camino.

| CA | Módulo | data-testid | Prueba |
|---|---|---|---|
| CA1 Sin tramos no accesibles | `RouteService` (`evitar_escaleras`) · `RutaManager.setEvitarEscaleras` | `p9-sin-escaleras` | `RouteServiceTest`, `GrafoCacheTest`, `RutaApiTest`, `ruta.spec.ts` |
| CA2 Si no hay ruta accesible, se informa | `RutaException::SIN_RUTA` | `p5-mensaje` | `RouteServiceTest` |

## HU-18 · Importar el campus (nodos y tramos)

| CA | Módulo | Prueba |
|---|---|---|
| CA1 `campus:importar` carga nodos y tramos | `ImportarCampus` · `CampusImporter` | `ImportadorTest` |
| CA2 Distancia automática (Haversine) | `CampusImporter::importar` · `Geo::haversine` | `ImportadorTest`, `GeoTest` |
| CA3 Reejecutar no duplica | `updateOrCreate` por `code`; tramo A-B = B-A | `ImportadorTest` |
| — Asigna la entrada de cada edificio (`entrance_of`) | `CampusImporter::importar` | `ImportadorTest` |
| — Validación de entradas | `leerNodos`, `leerTramos` | `CampusImporterParseTest` |
| — No reactiva tramos bloqueados | `importar` no escribe `is_active` | `ImportadorTest` |

## Contratos que comparte con otras historias

| Contrato | Quién lo respeta |
|---|---|
| Caché del grafo `grafo.v1`; activar/desactivar solo con `$edge->update()` | HU-14 (admin de tramos) |
| Eventos `campus:origen-cambiado`, `campus:solicitar-ruta`, `campus:ruta-calculada` | HU-01 (mapa), HU-03 (ficha), HU-07 (asistente) |
| Evento `campus:ver-edificio {edificio_id, sala_id}` | HU-03: abre el plano del piso y resalta la sala |
| Cada edificio tiene `entrance_node_id`; el admin crea el edificio **antes** de importar | HU-11, importador |
| `buildings.polygon` = `[[lat, lng], ...]` | HU-01, HU-11 |
| Salas sin nodo: `rooms.plan_x/plan_y` (0-100) sobre `floors.plan_path` | HU-03, HU-11 |
