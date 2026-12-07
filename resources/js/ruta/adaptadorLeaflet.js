/**
 * Adaptador de RutaManager a Leaflet: dibuja la ruta como una polilínea con
 * marcadores de origen (verde) y destino (rojo) y ajusta el zoom para verla.
 */
export function crearAdaptadorLeaflet({ L, map, estilo = {} }) {
    const linea = { color: '#2563eb', weight: 6, opacity: 0.9, ...estilo };
    const punto = { radius: 7, color: '#fff', weight: 2, fillOpacity: 1 };
    let capa = null;

    return {
        limpiar() {
            capa?.remove();
            capa = null;
        },

        /** @param {Array<[number, number]>} puntos [lat, lng] en orden de recorrido */
        dibujar(puntos) {
            capa = L.layerGroup([
                L.polyline(puntos, linea),
                L.circleMarker(puntos[0], { ...punto, fillColor: '#16a34a' }),
                L.circleMarker(puntos.at(-1), { ...punto, fillColor: '#dc2626' }),
            ]).addTo(map);

            map.fitBounds(L.latLngBounds(puntos), { padding: [40, 40], maxZoom: 20 });
        },
    };
}
