/**
 * Origen de la ruta (HU-04): decide desde dónde parte el usuario.
 *
 * Estados:
 *   EXTERIOR     El GPS manda; cada lectura se resuelve al nodo más cercano.
 *   EN_EDIFICIO  Entró al polígono de un edificio: el origen queda fijo en su
 *                ENTRADA y solo cambia si el usuario lo indica (HU-04 CA5). El
 *                GPS no es confiable adentro y el interior no es un grafo.
 *   MANUAL       El usuario eligió "Estoy en...": se ignora el GPS.
 *
 * Eventos (sobre `destino`, por defecto window):
 *   campus:origen-cambiado       {nodo_id, lat, lng, fuente}
 *   campus:origen-en-edificio    {edificio}   -> avisar "Estás en X; la ruta parte de su entrada"
 *   campus:origen-precision-baja {nodo_id}    -> avisar que puede no ser exacto
 *   campus:origen-fuera-campus   {}           -> ofrecer origen manual
 */
export const ESTADOS = Object.freeze({
    EXTERIOR: 'EXTERIOR',
    EN_EDIFICIO: 'EN_EDIFICIO',
    MANUAL: 'MANUAL',
});

export class OrigenManager {
    #provider;
    #fetch;
    #destino;
    #url;

    estado = ESTADOS.EXTERIOR;
    ultimoOrigen = null;

    /**
     * @param {object} opciones
     * @param {import('./UbicacionProvider.js').UbicacionProvider} opciones.provider
     * @param {Function} [opciones.fetchFn]
     * @param {EventTarget} [opciones.destino]
     * @param {string} [opciones.url]
     */
    constructor({ provider, fetchFn = globalThis.fetch?.bind(globalThis), destino = globalThis, url = '/api/ubicacion/resolver' }) {
        this.#provider = provider;
        this.#fetch = fetchFn;
        this.#destino = destino;
        this.#url = url;
    }

    iniciar(alError) {
        this.#provider.alCambiar((lectura) => this.#alLectura(lectura));
        this.#provider.iniciar(alError);
    }

    /** El usuario eligió su ubicación a mano ("Estoy en..."). */
    fijarManual({ nodo_id }) {
        this.estado = ESTADOS.MANUAL;
        this.#fijar({ nodo_id, lat: null, lng: null, fuente: 'manual' });
    }

    /** Vuelve a usar el GPS (p. ej. al salir del edificio). */
    reanudarGps() {
        this.estado = ESTADOS.EXTERIOR;
    }

    async #alLectura(lectura) {
        if (this.estado !== ESTADOS.EXTERIOR) {
            return; // en un edificio o manual: el GPS no cambia el origen
        }

        const datos = await this.#resolver(lectura);
        if (!datos || datos.descartada) {
            return;
        }

        if (datos.fuera_campus) {
            this.#emitir('campus:origen-fuera-campus', {});

            return;
        }

        const origen = { nodo_id: datos.nodo.id, lat: lectura.lat, lng: lectura.lng, fuente: 'gps' };

        if (datos.edificio) {
            this.estado = ESTADOS.EN_EDIFICIO;
            this.#fijar({ ...origen, fuente: 'gps-edificio' });
            this.#emitir('campus:origen-en-edificio', { edificio: datos.edificio });

            return;
        }

        this.#fijar(origen);
        if (datos.requiere_confirmacion) {
            this.#emitir('campus:origen-precision-baja', { nodo_id: datos.nodo.id });
        }
    }

    async #resolver(lectura) {
        try {
            const respuesta = await this.#fetch(this.#url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ lat: lectura.lat, lng: lectura.lng, precision: lectura.precision }),
            });
            const json = await respuesta.json();

            return json.ok ? json.data : null;
        } catch {
            return null; // sin red: se conserva el último origen
        }
    }

    #fijar(origen) {
        this.ultimoOrigen = origen;
        this.#emitir('campus:origen-cambiado', origen);
    }

    #emitir(nombre, detalle) {
        this.#destino.dispatchEvent(new CustomEvent(nombre, { detail: detalle }));
    }
}
