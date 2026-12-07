/**
 * Filtro de lecturas de GPS (HU-04 CA6).
 *
 * Una lectura es { lat, lng, precision, timestamp } con precision en metros
 * y timestamp en milisegundos. Los umbrales coinciden con config/campus.php.
 */

const POR_DEFECTO = {
    precisionDescartarM: 50, // peor precisión que esto: se descarta
    velocidadMaxMs: 20,      // más de ~20 m en 1 s: salto imposible
};

const RADIO_TIERRA_M = 6371000;

/** Distancia en metros entre dos puntos {lat, lng} (Haversine). */
export function distanciaM(a, b) {
    const rad = (g) => (g * Math.PI) / 180;
    const dLat = rad(b.lat - a.lat);
    const dLng = rad(b.lng - a.lng);
    const h =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;

    return RADIO_TIERRA_M * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
}

/**
 * @param {{lat:number,lng:number,precision:?number,timestamp:number}} lectura
 * @param {?{lat:number,lng:number,timestamp:number}} anterior Última lectura aceptada
 * @param {object} [cfg] Umbrales opcionales
 * @returns {boolean} true si la lectura se puede usar
 */
export function esLecturaValida(lectura, anterior = null, cfg = {}) {
    const c = { ...POR_DEFECTO, ...cfg };

    if (lectura.precision != null && lectura.precision > c.precisionDescartarM) {
        return false;
    }

    if (anterior) {
        const segundos = Math.max((lectura.timestamp - anterior.timestamp) / 1000, 1);
        if (distanciaM(lectura, anterior) / segundos > c.velocidadMaxMs) {
            return false;
        }
    }

    return true;
}
