/**
 * HU-05 · Obtener una ruta (lógica del navegador).
 *
 * La ruta es SIEMPRE por el grafo exterior y termina en la entrada de un
 * edificio (o en un punto). El interior de los edificios no es parte de la
 * ruta: al llegar se ofrece "Ver detalle del edificio" (plano del piso).
 *
 * RutaManager no conoce Leaflet ni el DOM: recibe un `mapa` y una `vista`
 * (adaptadores) y se comunica con el resto por eventos.
 *
 * Eventos que escucha (sobre `destino`, por defecto window):
 *   campus:origen-cambiado   {nodo_id, ...}               fija el origen
 *   campus:solicitar-ruta    {destino: {tipo, id}}        pide una ruta
 * Evento que emite:
 *   campus:ruta-calculada    {resultado}                  data de /api/ruta
 *
 * Interfaz `mapa`:  limpiar(), dibujar(puntos)
 * Interfaz `vista`: limpiar(), mostrarResumen({distancia, tiempo, avisos, destino}), mostrarMensaje(texto, tipo)
 */

export const MENSAJES = Object.freeze({
    YA_AQUI: 'Ya estás aquí.',
    SIN_RUTA: 'No hay ruta disponible por obras o cierres.',
    DESTINO_INVALIDO: 'No se encontró un punto de llegada para ese destino.',
    NODO_INEXISTENTE: 'Tu ubicación de origen ya no existe en el mapa. Elige otra.',
    VALIDACION: 'No se pudo calcular la ruta con los datos enviados.',
    SIN_ORIGEN: 'Primero indica dónde estás.',
    RED: 'No se pudo conectar con el servidor. Intenta de nuevo.',
});

/** 182.4 -> "182 m"; 1250 -> "1,3 km" */
export function formatearDistancia(metros) {
    if (metros < 1000) {
        return `${Math.round(metros)} m`;
    }

    return `${(metros / 1000).toFixed(1).replace('.', ',')} km`;
}

/** 140 s -> "2 min"; nunca menos de 1 min. */
export function formatearTiempo(segundos) {
    const minutos = Math.max(1, Math.round(segundos / 60));
    if (minutos < 60) {
        return `${minutos} min`;
    }

    return `${Math.floor(minutos / 60)} h ${minutos % 60} min`;
}

export class RutaManager {
    #mapa;
    #vista;
    #fetch;
    #destino;
    #url;
    #secuencia = 0;

    origen = null;
    ultimaSolicitud = null;
    evitarEscaleras = false;
    resultado = null;

    constructor({ mapa, vista, fetchFn = globalThis.fetch?.bind(globalThis), destino = globalThis, url = '/api/ruta' }) {
        this.#mapa = mapa;
        this.#vista = vista;
        this.#fetch = fetchFn;
        this.#destino = destino;
        this.#url = url;
    }

    iniciar() {
        this.#destino.addEventListener('campus:origen-cambiado', (e) => this.#alCambiarOrigen(e.detail));
        this.#destino.addEventListener('campus:solicitar-ruta', (e) => this.solicitar(e.detail));
    }

    /** HU-09: activa o desactiva "sin escaleras" y recalcula la ruta actual. */
    setEvitarEscaleras(valor) {
        this.evitarEscaleras = Boolean(valor);
        if (this.ultimaSolicitud) {
            return this.solicitar(this.ultimaSolicitud);
        }
    }

    /** @param {{destino: {tipo: string, id: number}}} solicitud */
    async solicitar(solicitud) {
        this.ultimaSolicitud = { destino: solicitud.destino };

        if (!this.origen) {
            this.#vista.mostrarMensaje(MENSAJES.SIN_ORIGEN, 'error');

            return;
        }

        const secuencia = ++this.#secuencia;
        const respuesta = await this.#pedir(solicitud.destino);

        if (secuencia !== this.#secuencia) {
            return; // llegó una respuesta vieja: ya se pidió otra ruta
        }

        if (!respuesta.ok) {
            this.#mostrarError(respuesta.error);

            return;
        }

        this.#mostrarRuta(respuesta.data);
    }

    async #pedir(destino) {
        try {
            const res = await this.#fetch(this.#url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    origen: { nodo_id: this.origen.nodo_id },
                    destino,
                    evitar_escaleras: this.evitarEscaleras,
                }),
            });

            return await res.json();
        } catch {
            return { ok: false, error: { codigo: 'RED', mensaje: MENSAJES.RED } };
        }
    }

    #mostrarRuta(data) {
        this.resultado = data;
        this.#mapa.limpiar();
        this.#mapa.dibujar(data.puntos);

        this.#vista.mostrarResumen({
            distancia: formatearDistancia(data.distancia_m),
            tiempo: formatearTiempo(data.tiempo_s),
            avisos: data.avisos,
            destino: data.destino,
        });

        this.#destino.dispatchEvent(new CustomEvent('campus:ruta-calculada', { detail: { resultado: data } }));
    }

    #mostrarError(error) {
        this.resultado = null;
        this.#mapa.limpiar();
        this.#vista.limpiar();
        this.#vista.mostrarMensaje(MENSAJES[error.codigo] ?? error.mensaje, error.codigo === 'YA_AQUI' ? 'info' : 'error');
    }

    #alCambiarOrigen(origen) {
        const cambioDeNodo = this.origen?.nodo_id !== origen.nodo_id;
        this.origen = origen;

        // Si ya había una ruta pedida, se recalcula solo cuando el origen cambia de nodo.
        if (cambioDeNodo && this.ultimaSolicitud) {
            this.solicitar(this.ultimaSolicitud);
        }
    }
}
