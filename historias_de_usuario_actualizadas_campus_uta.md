# Historias de Usuario – Mapa Web Inteligente del Campus UTA

Ingeniería de Software 2 · Universidad de Tarapacá · Aplicación Práctica Final 2026 · Entrega: 10/12/2026

---

## Usuario público

### HU-01 · Ver el mapa del campus (Alta)
`Labels: historia alta publico`

**Como** visitante, **quiero** ver el mapa con los edificios del campus, **para** orientarme y reconocer dónde está cada uno.

**Criterios de aceptación**
- [ ] El mapa carga con los polígonos de todos los edificios, con nombre y color por tipo.
- [ ] Al seleccionar un edificio se abre su ficha en un panel lateral.
- [ ] Los edificios con plano muestran el botón "Ver detalle", que abre el plano del edificio (HU-20).
- [ ] Los avisos activos aparecen como íconos sobre el tramo o edificio afectado.
- [ ] El mapa muestra mi ubicación de origen y la ruta calculada (HU-04 y HU-05).

**Tareas:** Backend · Frontend · Test Playwright

---

### HU-02 · Buscar lugares (Alta)
`Labels: historia alta publico`

**Como** estudiante, **quiero** buscar por nombre de edificio, sala u oficina, **para** encontrar rápido lo que necesito.

**Criterios de aceptación**
- [ ] La búsqueda acepta coincidencias parciales y no distingue tildes ni mayúsculas. También encuentra por nombres alternativos (por ejemplo, "jefe de carrera").
- [ ] Se puede filtrar por tipo de lugar (edificio o sala) y por piso (solo salas).
- [ ] Al elegir un edificio, el mapa se centra en él y abre su ficha. Al elegir una sala, el mapa se centra en su edificio y abre la ficha de la sala, que indica el piso.
- [ ] Sin resultados, se muestra "No encontramos coincidencias".
- [ ] Los resultados son edificios y salas, nunca puntos técnicos del mapa.

**Tareas:** Backend · Frontend · Test Playwright

---

### HU-03 · Consultar la ficha de un lugar (Alta)
`Labels: historia alta publico`

**Como** visitante, **quiero** ver los datos y fotos de un edificio, piso o sala, **para** reconocerlo visualmente y conocer su horario.

**Criterios de aceptación**
- [ ] La ficha del edificio muestra nombre, descripción, horario general, pisos y galería de fotos, y el botón "Ver detalle" si el edificio tiene plano.
- [ ] La ficha de piso muestra su descripción, la lista de salas y una foto.
- [ ] La ficha de sala muestra nombre, tipo, ubicación textual, horario de atención y fotos, y un botón "Ver en el plano".
- [ ] Si hay horario cargado, se muestra el estado abierto/cerrado; si no, no se muestra estado.
- [ ] La ficha ofrece "Cómo llegar" (ruta hasta la entrada del edificio) y "Estoy aquí" (fija mi origen en la entrada del edificio).
- [ ] Un edificio sin plano muestra solo datos y fotos, sin botón de detalle.

**Tareas:** Backend · Frontend · Test Playwright

---

### HU-04 · Definir mi ubicación de origen (Alta)
`Labels: historia alta publico`

**Como** usuario, **quiero** indicar dónde estoy, **para** que el sistema calcule la ruta desde ese punto.

**Criterios de aceptación**
- [ ] Al aceptar el permiso, el sistema usa la geolocalización del dispositivo y marca mi posición.
- [ ] Si niego el permiso, puedo elegir mi origen desde una lista o buscador ("Estoy en…").
- [ ] Si estoy fuera del campus (más de ~150 m), se avisa y se ofrece el origen manual.
- [ ] Si la precisión es peor que ~30 m, se fija el origen pero se avisa que puede no ser exacto.
- [ ] Si estoy dentro de un edificio, mi origen es su entrada, se me avisa, y solo cambia si yo lo indico.
- [ ] Las lecturas con precisión peor que 50 m o con saltos imposibles se descartan.

**Tareas:** Backend · Frontend · Test Playwright

---

### HU-05 · Obtener una ruta (Alta)
`Labels: historia alta publico`

**Como** estudiante, **quiero** obtener el camino más corto hasta mi destino, **para** llegar sin perderme.

**Criterios de aceptación**
- [ ] Dado un origen y un destino, se dibuja la ruta sobre el mapa y se muestra distancia y tiempo estimado.
- [ ] La ruta nunca atraviesa tramos desactivados.
- [ ] La ruta recorre el exterior del campus y termina en la entrada del edificio de destino.
- [ ] Si el destino es una sala, la ruta llega a la entrada de su edificio y se ofrece "Ver detalle" con la sala resaltada.
- [ ] Si no existe ruta, se muestra "No hay ruta disponible por obras o cierres".
- [ ] Si origen y destino coinciden, se muestra "Ya estás aquí".

**Tareas:** Backend · Frontend · Test Playwright

---

### HU-06 · Ver avisos en mi ruta (Alta)
`Labels: historia alta publico`

**Como** usuario, **quiero** que se me informe de obras o mantenimiento en mi camino, **para** prever demoras.

**Criterios de aceptación**
- [ ] Los avisos vigentes se ven en el mapa y en el panel lateral.
- [ ] Si la ruta pasa por un tramo con aviso, o llega a un edificio con aviso, el resumen lo indica.
- [ ] Un aviso con fecha de fin vencida deja de mostrarse.

---

### HU-07 · Usar el asistente en lenguaje natural (Pendiente)
`Labels: historia pendiente publico`

> **Estado: Pendiente.** La técnica de PLN y el alcance de las intenciones se decidirán cuando se inicie su implementación. Los criterios siguientes son la referencia inicial y pueden cambiar. El contrato de interfaz del microservicio (`{intencion, confianza, entidades}`) se mantiene.

**Como** visitante, **quiero** escribir mi consulta en español, **para** obtener la respuesta sin navegar por menús.

**Criterios de aceptación**
- [ ] "¿Dónde está jefatura?" responde con edificio, piso y horario, y centra el mapa en el edificio.
- [ ] "¿A qué hora atiende la biblioteca?" responde con el horario y su estado actual.
- [ ] "Llévame al lab 2" calcula y dibuja la ruta hasta la entrada del edificio donde está.
- [ ] Una consulta ajena al campus responde "Solo puedo ayudarte con el campus".
- [ ] Si la consulta es ambigua, el asistente ofrece opciones para elegir.
- [ ] Una pregunta de disponibilidad responde que no hay ese dato y entrega el horario de atención.
- [ ] Si el servicio de PLN no responde en 3 s, el asistente pasa a modo básico por palabra clave y lo informa.

---

### HU-08 · Reportar una restricción de accesibilidad (Opcional)
`Labels: historia opcional publico`

**Como** usuario con movilidad reducida, **quiero** reportar un obstáculo, **para** que la administración lo corrija.

**Criterios de aceptación**
- [ ] Un formulario permite describir el problema y asociarlo a un lugar.
- [ ] El reporte queda guardado con estado "pendiente".

---

### HU-09 · Evitar escaleras en mi ruta (Opcional)
`Labels: historia opcional publico`

**Como** usuario con movilidad reducida, **quiero** una ruta sin escaleras, **para** poder desplazarme con autonomía.

**Criterios de aceptación**
- [ ] Con la opción activa, la ruta no usa escaleras exteriores ni tramos marcados como no accesibles, y toma rampas u otro camino.
- [ ] Si no existe ruta accesible, se informa claramente.
- *Nota de diseño:* se mantiene la columna `tramos.accesible` y el parámetro `evitar_escaleras` en `RouteService`.

---

### HU-20 · Ver el plano de un edificio (Alta)
`Labels: historia alta publico`

**Como** visitante, **quiero** ver el plano de cada piso de un edificio con sus salas y escaleras, **para** encontrar una sala una vez que llegue.

**Criterios de aceptación**
- [ ] El plano se abre desde "Ver detalle" (mapa, ficha o resumen de ruta) y se puede cerrar para volver al mapa.
- [ ] Tiene un selector de pisos y muestra el plano del piso elegido.
- [ ] Las salas aparecen marcadas con su nombre; las escaleras y ascensores se ven dibujados.
- [ ] Si llego desde una sala (búsqueda, ficha o ruta), se abre el piso correcto y la sala queda resaltada.
- [ ] Un piso sin plano muestra la lista de sus salas.

**Tareas:** Backend · Frontend · Test Playwright

---

## Administrador

### HU-10 · Iniciar sesión (Alta)
`Labels: historia alta admin` *(Anteriormente HU-A1)*

**Como** administrador, **quiero** autenticarme, **para** acceder al panel de gestión.

**Criterios de aceptación**
- [ ] Credenciales válidas llevan al panel.
- [ ] Credenciales inválidas muestran un error y no dan acceso.
- [ ] Cualquier ruta `/admin/*` sin sesión redirige al login.

---

### HU-11 · Gestionar edificios, pisos y salas (Alta)
`Labels: historia alta admin` *(Anteriormente HU-A2)*

**Como** administrador, **quiero** crear, editar y eliminar edificios, pisos y salas, **para** mantener la información actualizada sin tocar código.

**Criterios de aceptación**
- [ ] Puedo realizar el CRUD completo de cada nivel.
- [ ] Todo edificio que pueda ser destino tiene un nodo de entrada del grafo. Toda sala pertenece a un piso.
- [ ] No se puede eliminar un piso que tiene salas.
- [ ] Los formularios validan los campos obligatorios y muestran los errores.
- [ ] Tras guardar, el cambio es visible de inmediato en el mapa público.
- [ ] El contorno del edificio se carga pegando un GeoJSON; se rechaza si no es un polígono válido.
- [ ] Al guardar un edificio o sala, se actualiza su texto de búsqueda (nombre y nombres alternativos).

**Tareas:** Backend · Frontend · Test Playwright

---

### HU-12 · Gestionar horarios de atención (Alta)
`Labels: historia alta admin` *(Anteriormente HU-A3)*

**Como** administrador, **quiero** definir el horario de atención de un lugar, **para** que los usuarios sepan cuándo está abierto.

**Criterios de aceptación**
- [ ] Puedo agregar, editar y eliminar bloques por día y rango horario.
- [ ] La hora de término debe ser posterior a la de inicio.

---

### HU-13 · Gestionar fotos (Media)
`Labels: historia media admin` *(Anteriormente HU-A4)*

**Como** administrador, **quiero** subir y ordenar fotos de edificios, pisos y salas, **para** que las fichas ayuden a reconocer los lugares.

**Criterios de aceptación**
- [ ] Solo se aceptan jpg, png y webp de hasta 2 MB.
- [ ] Las imágenes se redimensionan y se genera miniatura.
- [ ] Puedo reordenar y eliminar fotos.

---

### HU-14 · Activar y desactivar tramos (Alta)
`Labels: historia alta admin` *(Anteriormente HU-A5)*

**Como** administrador, **quiero** habilitar o bloquear tramos del grafo peatonal, **para** reflejar cierres reales en las rutas.

**Criterios de aceptación**
- [ ] Veo los tramos del grafo exterior dibujados en un mapa y los alterno con un interruptor.
- [ ] Tras desactivar un tramo, la misma ruta cambia de desvío sin reiniciar nada.
- [ ] Si el cierre aísla el destino, el usuario recibe el mensaje de ruta no disponible.

---

### HU-15 · Publicar y retirar avisos (Alta)
`Labels: historia alta admin` *(Anteriormente HU-A6)*

**Como** administrador, **quiero** publicar avisos de estado, **para** informar mantenimiento u obras.

**Criterios de aceptación**
- [ ] Un aviso tiene texto, tipo, objetivo (tramo o edificio), fecha de inicio y fecha de fin opcional.
- [ ] Un aviso informa pero no bloquea la ruta.
- [ ] Puedo marcar "desactivar también el tramo" al publicarlo.
- [ ] Puedo retirar un aviso antes de su vencimiento.

---

### HU-16 · Revisar reportes de accesibilidad (Opcional)
`Labels: historia opcional admin` *(Anteriormente HU-A7)*

**Como** administrador, **quiero** ver los reportes pendientes, **para** atenderlos.

**Criterios de aceptación**
- [ ] Veo la lista de reportes con su estado.
- [ ] Puedo marcar un reporte como revisado.

---

### HU-21 · Subir planos y ubicar salas (Alta)
`Labels: historia alta admin`

**Como** administrador, **quiero** subir el plano de un piso y ubicar sus salas sobre él, **para** que los usuarios vean dónde está cada sala.

**Criterios de aceptación**
- [ ] Puedo subir el plano de un piso en SVG, PNG o JPG, de hasta 5 MB.
- [ ] Hago clic sobre el plano para ubicar cada sala; la posición se guarda como porcentaje del plano.
- [ ] Veo todas las salas del piso marcadas sobre el plano.
- [ ] Puedo reemplazar el plano sin perder la ubicación de las salas.

**Tareas:** Backend · Frontend · Test Playwright

---

## Modo demostración

### HU-17 · Simular mi ubicación (Alta)
`Labels: historia alta demo` *(Anteriormente HU-D1)*

**Como** integrante del equipo, **quiero** fijar una ubicación simulada, **para** demostrar el sistema sin depender del GPS real.

**Criterios de aceptación**
- [ ] Con `APP_DEMO_MODE=true`, aparece el simulador con clic en el mapa, campos lat/lng y selector de piso.
- [ ] Con `APP_DEMO_MODE=false`, el simulador no se carga ni es accesible.
- [ ] El resto del sistema usa la posición simulada igual que la real.

---

## Historias técnicas (habilitadoras)

### HU-18 · Importar el campus (Alta)
`Labels: historia alta tecnica` *(Anteriormente HU-T1)*

**Como** equipo de desarrollo, **quiero** un comando que cargue GeoJSON y CSV en la base de datos, **para** poblar y resincronizar los datos de forma repetible.

**Criterios de aceptación**
- [ ] `php artisan campus:importar` carga los nodos y tramos del grafo exterior y asigna la entrada de cada edificio.
- [ ] La distancia de cada tramo se calcula automáticamente.
- [ ] Reejecutarlo no duplica datos.
- [ ] Informa todos los errores del archivo (códigos repetidos, tipos inválidos, nodos o edificios inexistentes) y no guarda nada si hay alguno.
- [ ] No reactiva un tramo que el administrador bloqueó.

**Tareas:** Backend · Test PHPUnit

---

### HU-19 · Sincronizar el asistente con los datos (Pendiente)
`Labels: historia pendiente tecnica` *(Anteriormente HU-T2)*

> **Estado: Pendiente.** Depende de la decisión sobre el PLN (HU-07).

**Como** administrador, **quiero** que el asistente conozca los lugares que creo, **para** no tener que reconfigurarlo.

**Criterios de aceptación**
- [ ] Tras crear o editar una sala, el asistente la reconoce sin reiniciar servicios.