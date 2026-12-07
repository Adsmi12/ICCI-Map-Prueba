/**
 * Interfaz común de las fuentes de ubicación (GPS real, simulador de demo...).
 * El resto del sistema solo usa esta clase y no sabe cuál hay detrás.
 */
export class UbicacionProvider {
    #oyentes = new Set();

    /** Comienza a emitir lecturas. Las subclases deben implementarlo. */
    iniciar() {
        throw new Error('UbicacionProvider.iniciar() no está implementado');
    }

    /** Deja de emitir lecturas. */
    detener() {}

    /** Registra un oyente de lecturas; devuelve una función para darlo de baja. */
    alCambiar(oyente) {
        this.#oyentes.add(oyente);

        return () => this.#oyentes.delete(oyente);
    }

    /** Uso interno de las subclases. */
    _emitir(lectura) {
        this.#oyentes.forEach((oyente) => oyente(lectura));
    }
}
