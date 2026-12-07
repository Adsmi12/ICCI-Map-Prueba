/**
 * Página de prueba de rutas y ubicación (HU-05, HU-04, HU-09).
 *
 * Reúne los módulos reales (GeolocationProvider, OrigenManager, PanelOrigen,
 * RutaManager) sobre un mapa mínimo de Leaflet. Cuando exista el mapa de
 * HU-01, la integración es la misma: se pasa a `crearAdaptadorLeaflet` el
 * mapa real.
 *
 * La ruta termina en la entrada de un edificio. "Ver detalle" emite
 * campus:ver-edificio; aquí solo se muestra un aviso, porque el plano del
 * piso lo implementa la ficha del edificio (HU-03).
 *
 * Requiere:  npm install leaflet
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { GeolocationProvider } from '../ubicacion/GeolocationProvider.js';
import { OrigenManager } from '../ubicacion/origen.js';
import { PanelOrigen } from '../ubicacion/panelOrigen.js';
import { RutaManager } from '../ruta/ruta.js';
import { crearAdaptadorLeaflet } from '../ruta/adaptadorLeaflet.js';
import { crearVistaDom } from '../ruta/vistaDom.js';

const q = (id) => document.querySelector(`[data-testid="${id}"]`);

const opcion = (valor, texto) => {
    const o = document.createElement('option');
    o.value = valor;
    o.textContent = texto;

    return o;
};

const grupo = (titulo, opciones) => {
    const g = document.createElement('optgroup');
    g.label = titulo;
    g.append(...opciones);

    return g;
};

async function main() {
    const { data } = await (await fetch('/api/grafo', { headers: { Accept: 'application/json' } })).json();
    const nodos = new Map(data.nodos.map((n) => [n.id, n]));

    // --- Mapa base ---
    const centro = [
        data.nodos.reduce((s, n) => s + n.lat, 0) / data.nodos.length,
        data.nodos.reduce((s, n) => s + n.lng, 0) / data.nodos.length,
    ];
    const map = L.map('mapa', { maxZoom: 20 }).setView(centro, 19);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 20, maxNativeZoom: 19, attribution: '© OpenStreetMap',
    }).addTo(map);

    // --- Grafo exterior: tramos (rojos y punteados si están bloqueados) y nodos ---
    data.tramos.forEach((t) => {
        const a = nodos.get(t.a);
        const b = nodos.get(t.b);
        if (!a || !b) return;
        L.polyline([[a.lat, a.lng], [b.lat, b.lng]], {
            color: t.is_active ? '#94a3b8' : '#dc2626', weight: 3, dashArray: t.is_active ? null : '6 6',
        }).bindTooltip(t.type).addTo(map);
    });
    data.nodos.forEach((n) =>
        L.circleMarker([n.lat, n.lng], { radius: n.is_reference ? 6 : 3, color: '#475569', fillOpacity: 1 })
            .bindTooltip(`${n.code} · ${n.name}`).addTo(map)
    );

    // --- Destinos: edificios, salas y puntos del grafo ---
    const selDestino = q('p5-destino-select');
    const nombreEdificio = new Map(data.edificios.map((e) => [e.id, e.name]));
    selDestino.replaceChildren(
        grupo('Edificios', data.edificios.map((e) => opcion(`building:${e.id}`, e.name))),
        grupo('Salas', data.salas.map((s) => opcion(`room:${s.id}`, `${s.name} · ${nombreEdificio.get(s.edificio_id)} · piso ${s.piso}`))),
        grupo('Puntos', data.nodos.map((n) => opcion(`node:${n.id}`, `${n.code} · ${n.name}`))),
    );
    q('p5-ir').addEventListener('click', () => {
        const [tipo, id] = selDestino.value.split(':');
        window.dispatchEvent(new CustomEvent('campus:solicitar-ruta', { detail: { destino: { tipo, id: Number(id) } } }));
    });

    // --- Ruta (HU-05 / HU-09) ---
    const ruta = new RutaManager({
        mapa: crearAdaptadorLeaflet({ L, map }),
        vista: crearVistaDom(document.body),
    });
    ruta.iniciar();
    q('p9-sin-escaleras').addEventListener('change', (e) => ruta.setEvitarEscaleras(e.target.checked));

    // "Ver detalle del edificio": aquí solo se avisa; el plano es de la ficha del edificio (HU-03).
    const detalle = q('p5-detalle-edificio');
    window.addEventListener('campus:ruta-calculada', () => { detalle.hidden = true; });
    window.addEventListener('campus:ver-edificio', (e) => {
        const sala = data.salas.find((s) => s.id === e.detail.sala_id);
        detalle.textContent = `Aquí se abriría el plano de ${nombreEdificio.get(e.detail.edificio_id)}`
            + (sala ? `, con la sala "${sala.name}" resaltada en el piso ${sala.piso}` : '') + ' (HU-03).';
        detalle.hidden = false;
    });

    // --- Origen (HU-04) ---
    const origen = new OrigenManager({ provider: new GeolocationProvider() });
    const panel = new PanelOrigen({ origen, raiz: document.body });
    await panel.iniciar();

    let marcador = null;
    window.addEventListener('campus:origen-cambiado', (e) => {
        const nodo = nodos.get(e.detail.nodo_id);
        if (!nodo) return;
        marcador?.remove();
        marcador = L.circleMarker([nodo.lat, nodo.lng], { radius: 9, color: '#fff', weight: 3, fillColor: '#2563eb', fillOpacity: 1 }).addTo(map);
        q('p4-origen-actual').textContent = `${nodo.name} (${e.detail.fuente})`;
    });

    let gpsIniciado = false;
    q('p4-usar-gps').addEventListener('click', () => {
        if (gpsIniciado) return;
        gpsIniciado = true;
        origen.iniciar(() => {
            gpsIniciado = false;
            panel.mensaje('No se pudo obtener tu ubicación. Elige tu origen manualmente.');
        });
    });
}

main();
