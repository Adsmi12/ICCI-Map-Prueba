/**
 * Panel de origen (HU-04): lista "Estoy en..." y avisos de ubicación (fuera
 * del campus, dentro de un edificio, precisión baja).
 *
 * data-testid: p4-origen-select, p4-mensaje
 */
export class PanelOrigen {
    #origen;
    #fetch;
    #destino;
    #raiz;

    /**
     * @param {object} opciones
     * @param {import('./origen.js').OrigenManager} opciones.origen
     * @param {HTMLElement} opciones.raiz Contenedor con los elementos del panel
     */
    constructor({ origen, raiz, fetchFn = globalThis.fetch?.bind(globalThis), destino = globalThis }) {
        this.#origen = origen;
        this.#raiz = raiz;
        this.#fetch = fetchFn;
        this.#destino = destino;
    }

    #el(id) {
        return this.#raiz.querySelector(`[data-testid="${id}"]`);
    }

    async iniciar() {
        await this.#cargarOrigenes();

        this.#el('p4-origen-select').addEventListener('change', (e) => this.#elegirManual(e.target));

        this.#destino.addEventListener('campus:origen-fuera-campus', () =>
            this.mensaje('Estás fuera del campus. Elige tu origen manualmente.')
        );
        this.#destino.addEventListener('campus:origen-en-edificio', (e) =>
            this.mensaje(`Estás en ${e.detail.edificio.nombre}. Tu ruta parte desde su entrada.`)
        );
        this.#destino.addEventListener('campus:origen-precision-baja', () =>
            this.mensaje('La precisión del GPS es baja. Si el punto no es correcto, elige tu origen manualmente.')
        );
    }

    mensaje(texto) {
        const el = this.#el('p4-mensaje');
        el.textContent = texto;
        el.hidden = !texto;
    }

    async #cargarOrigenes() {
        const lugares = await this.#obtener('/api/origenes');
        const select = this.#el('p4-origen-select');
        const opciones = lugares.map((l) => this.#opcion(l.id, l.edificio ? `${l.name} · ${l.edificio}` : l.name));
        select.replaceChildren(this.#opcion('', 'Estoy en…'), ...opciones);
    }

    #elegirManual(select) {
        if (!select.value) {
            return;
        }

        this.mensaje('');
        this.#origen.fijarManual({ nodo_id: Number(select.value) });
    }

    async #obtener(url) {
        try {
            const res = await this.#fetch(url, { headers: { Accept: 'application/json' } });
            const json = await res.json();

            return json.ok ? json.data : [];
        } catch {
            return [];
        }
    }

    #opcion(valor, texto) {
        const o = document.createElement('option');
        o.value = valor;
        o.textContent = texto;

        return o;
    }
}
