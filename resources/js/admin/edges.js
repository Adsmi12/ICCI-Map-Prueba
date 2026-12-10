import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const container = document.querySelector('[data-grafo-tramos]');

if (container) {
    const { nodos, tramos } = JSON.parse(container.dataset.grafoTramos);
    const nodosPorId = new Map(nodos.map((nodo) => [nodo.id, nodo]));
    const puntos = nodos
        .filter((nodo) => Number.isFinite(nodo.lat) && Number.isFinite(nodo.lng))
        .map((nodo) => [nodo.lat, nodo.lng]);
    const mapa = L.map(container, { maxZoom: 20 }).setView([0, 0], 2);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 20,
        maxNativeZoom: 19,
        attribution: '© OpenStreetMap',
    }).addTo(mapa);

    if (puntos.length > 0) {
        mapa.fitBounds(L.latLngBounds(puntos), { padding: [32, 32], maxZoom: 19 });
    }

    tramos.forEach((tramo) => {
        const nodoA = nodosPorId.get(tramo.node_a_id);
        const nodoB = nodosPorId.get(tramo.node_b_id);

        if (!nodoA || !nodoB) {
            return;
        }

        L.polyline([[nodoA.lat, nodoA.lng], [nodoB.lat, nodoB.lng]], {
            color: tramo.is_active ? '#059669' : '#dc2626',
            dashArray: tramo.is_active ? null : '7 6',
            weight: tramo.is_active ? 4 : 3,
        })
            .bindTooltip(`Tramo ${tramo.id}: ${nodoA.code} - ${nodoB.code} (${tramo.type})`)
            .addTo(mapa);
    });

    nodos.forEach((nodo) => {
        L.circleMarker([nodo.lat, nodo.lng], {
            radius: 4,
            color: nodo.is_active ? '#334155' : '#94a3b8',
            fillColor: nodo.is_active ? '#475569' : '#cbd5e1',
            fillOpacity: 1,
            weight: 1,
        })
            .bindTooltip(`${nodo.code} - ${nodo.name}`)
            .addTo(mapa);
    });
}
