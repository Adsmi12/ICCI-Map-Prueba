/**
 * Vista DOM del resumen de ruta. Busca sus elementos por data-testid dentro
 * de `raiz`; usa textContent (nunca innerHTML) porque los avisos los escribe
 * un administrador.
 *
 * data-testid: p5-resumen, p5-distancia, p5-tiempo, p5-destino, p5-ver-detalle,
 *              p6-avisos, p6-aviso, p5-mensaje
 *
 * Al pulsar "Ver detalle" emite campus:ver-edificio {edificio_id, sala_id}; lo
 * atiende la ficha del edificio (plano del piso), que es de otra historia.
 */
export function crearVistaDom(raiz, eventos = globalThis) {
    const q = (id) => raiz.querySelector(`[data-testid="${id}"]`);

    const lista = (el, textos, testid) => {
        el.replaceChildren(
            ...textos.map((texto) => {
                const li = document.createElement('li');
                li.textContent = texto;
                if (testid) li.dataset.testid = testid;

                return li;
            })
        );
    };

    /** "Jefatura de Carrera ICCI (piso 2) · DICI" */
    const describirDestino = (d) => {
        const partes = [d.sala ? `${d.sala.nombre} (piso ${d.sala.piso})` : d.nombre];
        if (d.edificio && d.edificio.nombre !== d.nombre) partes.push(d.edificio.nombre);

        return partes.join(' · ');
    };

    let alVerDetalle = null;
    q('p5-ver-detalle').addEventListener('click', () => alVerDetalle?.());

    return {
        limpiar() {
            q('p5-resumen').hidden = true;
            q('p5-mensaje').hidden = true;
        },

        mostrarResumen({ distancia, tiempo, avisos, destino }) {
            q('p5-mensaje').hidden = true;
            q('p5-distancia').textContent = distancia;
            q('p5-tiempo').textContent = tiempo;
            q('p5-destino').textContent = destino ? `Destino: ${describirDestino(destino)}` : '';
            lista(q('p6-avisos'), avisos.map((a) => (a.body ? `${a.title}: ${a.body}` : a.title)), 'p6-aviso');
            q('p6-avisos').hidden = avisos.length === 0;

            // Al llegar a un edificio se ofrece su detalle (plano); si el destino es una sala, se resalta.
            const edificio = destino?.edificio;
            q('p5-ver-detalle').hidden = !edificio;
            alVerDetalle = edificio
                ? () => eventos.dispatchEvent(new CustomEvent('campus:ver-edificio', {
                    detail: { edificio_id: edificio.id, sala_id: destino.sala?.id ?? null },
                }))
                : null;
            if (edificio) {
                q('p5-ver-detalle').textContent = `Ver detalle de ${edificio.nombre}`;
            }

            q('p5-resumen').hidden = false;
        },

        mostrarMensaje(texto, tipo = 'info') {
            const el = q('p5-mensaje');
            el.textContent = texto;
            el.dataset.tipo = tipo;
            el.hidden = false;
            q('p5-resumen').hidden = true;
        },
    };
}
