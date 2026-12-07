import { UbicacionProvider } from './UbicacionProvider.js';
import { esLecturaValida } from './lecturaGps.js';

/**
 * Ubicación real del dispositivo con navigator.geolocation.
 * Requiere HTTPS o localhost; en http://192.168.x.x el navegador la bloquea.
 */
export class GeolocationProvider extends UbicacionProvider {
    #geo;
    #cfg;
    #id = null;
    #ultima = null;

    /**
     * @param {Geolocation} [geo] Inyectable para pruebas
     * @param {object} [cfg] Umbrales de lecturaGps.js
     */
    constructor(geo = globalThis.navigator?.geolocation, cfg = {}) {
        super();
        this.#geo = geo;
        this.#cfg = cfg;
    }

    /** @param {(error: Error) => void} [alError] Permiso denegado, sin señal, etc. */
    iniciar(alError = () => {}) {
        if (!this.#geo) {
            alError(new Error('GEOLOCALIZACION_NO_DISPONIBLE'));

            return;
        }

        this.#id = this.#geo.watchPosition(
            (pos) => this.#procesar(pos),
            (error) => alError(error),
            { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
        );
    }

    detener() {
        if (this.#id !== null) {
            this.#geo?.clearWatch(this.#id);
            this.#id = null;
        }
    }

    #procesar(pos) {
        const lectura = {
            lat: pos.coords.latitude,
            lng: pos.coords.longitude,
            precision: pos.coords.accuracy,
            timestamp: pos.timestamp,
        };

        if (!esLecturaValida(lectura, this.#ultima, this.#cfg)) {
            return; // descartada: precisión mala o salto imposible
        }

        this.#ultima = lectura;
        this._emitir(lectura);
    }
}
