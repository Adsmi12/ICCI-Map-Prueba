// Pruebas de RutaManager y de la vista del resumen. Ejecutar: node --test tests/js/ruta.test.mjs
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { RutaManager, MENSAJES, formatearDistancia, formatearTiempo } from '../../resources/js/ruta/ruta.js';
import { crearVistaDom } from '../../resources/js/ruta/vistaDom.js';

const esperar = () => new Promise((r) => setTimeout(r, 0));

const destinoSala = {
    tipo: 'room', id: 9, nombre: 'Jefatura de Carrera ICCI',
    edificio: { id: 7, nombre: 'DICI' }, sala: { id: 9, nombre: 'Jefatura de Carrera ICCI', piso: 2 },
};
const datosRuta = {
    distancia_m: 91.8, tiempo_s: 71,
    puntos: [[0, 0], [0, 1], [0, 2]],
    avisos: [{ id: 1, title: 'Obras', body: 'Pasillo cerrado', type: 'advertencia' }],
    destino: destinoSala,
};

/** Arma un RutaManager con mapa, vista y red falsos que registran las llamadas. */
function armar(respuestas) {
    const llamadas = { mapa: [], vista: [], fetch: [] };
    const mapa = new Proxy({}, { get: (_, m) => (...a) => llamadas.mapa.push([m, ...a]) });
    const vista = new Proxy({}, { get: (_, m) => (...a) => llamadas.vista.push([m, ...a]) });
    const fetchFn = async (url, opciones) => {
        llamadas.fetch.push({ url, cuerpo: JSON.parse(opciones.body) });
        const r = respuestas.shift();
        if (r instanceof Error) throw r;

        return { json: async () => r };
    };
    const destino = new EventTarget();
    const eventos = [];
    destino.addEventListener('campus:ruta-calculada', (e) => eventos.push(e.detail));
    const manager = new RutaManager({ mapa, vista, fetchFn, destino });
    manager.iniciar();
    const origen = (nodo_id) => destino.dispatchEvent(new CustomEvent('campus:origen-cambiado', { detail: { nodo_id } }));
    const pedir = (id = 9) => destino.dispatchEvent(new CustomEvent('campus:solicitar-ruta', { detail: { destino: { tipo: 'room', id } } }));

    return { manager, llamadas, eventos, origen, pedir, destino };
}

test('formatearDistancia y formatearTiempo', () => {
    assert.equal(formatearDistancia(91.8), '92 m');
    assert.equal(formatearDistancia(1250), '1,3 km');
    assert.equal(formatearTiempo(20), '1 min');
    assert.equal(formatearTiempo(140), '2 min');
    assert.equal(formatearTiempo(4000), '1 h 7 min');
});

test('sin origen avisa y no llama a la API', async () => {
    const { llamadas, pedir } = armar([]);
    pedir();
    await esperar();
    assert.equal(llamadas.fetch.length, 0);
    assert.deepEqual(llamadas.vista[0], ['mostrarMensaje', MENSAJES.SIN_ORIGEN, 'error']);
});

test('ruta exitosa: envía origen y destino, dibuja los puntos y muestra el resumen', async () => {
    const { llamadas, eventos, origen, pedir } = armar([{ ok: true, data: datosRuta, error: null }]);
    origen(5);
    pedir(9);
    await esperar();

    assert.deepEqual(llamadas.fetch[0].cuerpo, { origen: { nodo_id: 5 }, destino: { tipo: 'room', id: 9 }, evitar_escaleras: false });
    assert.deepEqual(llamadas.mapa, [['limpiar'], ['dibujar', datosRuta.puntos]]);

    const resumen = llamadas.vista.find((c) => c[0] === 'mostrarResumen')[1];
    assert.equal(resumen.distancia, '92 m');
    assert.equal(resumen.tiempo, '1 min');
    assert.equal(resumen.avisos[0].title, 'Obras');
    assert.equal(resumen.destino.sala.piso, 2);
    assert.equal(eventos.length, 1);
});

test('errores de la API se traducen a mensajes del usuario', async () => {
    const casos = [
        ['SIN_RUTA', 'No hay ruta disponible por obras o cierres.', 'error'],
        ['YA_AQUI', 'Ya estás aquí.', 'info'],
        ['DESTINO_INVALIDO', MENSAJES.DESTINO_INVALIDO, 'error'],
    ];
    for (const [codigo, texto, tipo] of casos) {
        const { llamadas, origen, pedir } = armar([{ ok: false, data: null, error: { codigo, mensaje: 'x' } }]);
        origen(5);
        pedir();
        await esperar();
        assert.deepEqual(llamadas.vista.at(-1), ['mostrarMensaje', texto, tipo]);
        assert.ok(llamadas.mapa.some((c) => c[0] === 'limpiar'));
    }
});

test('un código de error desconocido usa el mensaje del servidor', async () => {
    const { llamadas, origen, pedir } = armar([{ ok: false, error: { codigo: 'OTRO', mensaje: 'Algo pasó' } }]);
    origen(5);
    pedir();
    await esperar();
    assert.deepEqual(llamadas.vista.at(-1), ['mostrarMensaje', 'Algo pasó', 'error']);
});

test('si falla la red muestra el mensaje de conexión', async () => {
    const { llamadas, origen, pedir } = armar([new Error('red')]);
    origen(5);
    pedir();
    await esperar();
    assert.deepEqual(llamadas.vista.at(-1), ['mostrarMensaje', MENSAJES.RED, 'error']);
});

test('HU-09: "sin escaleras" recalcula la ruta pedida con evitar_escaleras', async () => {
    const { manager, llamadas, origen, pedir } = armar([{ ok: true, data: datosRuta }, { ok: true, data: datosRuta }]);
    origen(5);
    pedir();
    await esperar();
    await manager.setEvitarEscaleras(true);

    assert.equal(llamadas.fetch.length, 2);
    assert.equal(llamadas.fetch[1].cuerpo.evitar_escaleras, true);
});

test('al cambiar de nodo de origen se recalcula; con el mismo nodo no', async () => {
    const { llamadas, origen, pedir } = armar([{ ok: true, data: datosRuta }, { ok: true, data: datosRuta }]);
    origen(5);
    pedir();
    await esperar();

    origen(5); // mismo nodo: sin recalcular
    await esperar();
    assert.equal(llamadas.fetch.length, 1);

    origen(6); // otro nodo: recalcula
    await esperar();
    assert.equal(llamadas.fetch.length, 2);
    assert.equal(llamadas.fetch[1].cuerpo.origen.nodo_id, 6);
});

test('una respuesta vieja no pisa a una más reciente', async () => {
    let soltarLenta;
    const lenta = new Promise((r) => { soltarLenta = r; });
    const llamadas = { mapa: [], vista: [] };
    const mapa = new Proxy({}, { get: (_, m) => (...a) => llamadas.mapa.push([m, ...a]) });
    const vista = new Proxy({}, { get: (_, m) => (...a) => llamadas.vista.push([m, ...a]) });
    let n = 0;
    const fetchFn = async () => {
        n++;
        if (n === 1) return { json: async () => { await lenta; return { ok: true, data: { ...datosRuta, distancia_m: 999 } }; } };

        return { json: async () => ({ ok: true, data: { ...datosRuta, distancia_m: 10 } }) };
    };
    const destino = new EventTarget();
    const manager = new RutaManager({ mapa, vista, fetchFn, destino });
    manager.iniciar();
    destino.dispatchEvent(new CustomEvent('campus:origen-cambiado', { detail: { nodo_id: 1 } }));

    const primera = manager.solicitar({ destino: { tipo: 'room', id: 1 } }); // lenta
    await manager.solicitar({ destino: { tipo: 'room', id: 2 } });            // rápida, más nueva
    soltarLenta();
    await primera;

    const resumenes = llamadas.vista.filter((c) => c[0] === 'mostrarResumen');
    assert.equal(resumenes.length, 1);
    assert.equal(resumenes[0][1].distancia, '10 m');
});

// ---------- Vista del resumen (DOM simulado) ----------

function elementoFalso() {
    const el = {
        hidden: false, textContent: '', dataset: {}, children: [], manejadores: {},
        replaceChildren(...hijos) { this.children = hijos; },
        addEventListener(evento, fn) { this.manejadores[evento] = fn; },
    };

    return el;
}

function armarVista() {
    globalThis.document = { createElement: () => elementoFalso() };
    const ids = ['p5-resumen', 'p5-distancia', 'p5-tiempo', 'p5-destino', 'p5-ver-detalle', 'p6-avisos', 'p5-pasos', 'p5-mensaje'];
    const els = Object.fromEntries(ids.map((id) => [id, elementoFalso()]));
    const raiz = { querySelector: (sel) => els[sel.match(/"(.+)"/)[1]] };
    const eventos = new EventTarget();
    const recibidos = [];
    eventos.addEventListener('campus:ver-edificio', (e) => recibidos.push(e.detail));

    return { vista: crearVistaDom(raiz, eventos), els, recibidos };
}

test('la vista muestra el destino con la sala y ofrece ver el detalle del edificio', () => {
    const { vista, els, recibidos } = armarVista();
    vista.mostrarResumen({ distancia: '92 m', tiempo: '1 min', avisos: [], destino: destinoSala });

    assert.equal(els['p5-destino'].textContent, 'Destino: Jefatura de Carrera ICCI (piso 2) · DICI');
    assert.equal(els['p5-ver-detalle'].hidden, false);
    assert.equal(els['p5-ver-detalle'].textContent, 'Ver detalle de DICI');

    els['p5-ver-detalle'].manejadores.click();
    assert.deepEqual(recibidos, [{ edificio_id: 7, sala_id: 9 }]);
});

test('si el destino es un edificio, el detalle no resalta ninguna sala', () => {
    const { vista, els, recibidos } = armarVista();
    const edificio = { tipo: 'building', id: 7, nombre: 'DICI', edificio: { id: 7, nombre: 'DICI' }, sala: null };
    vista.mostrarResumen({ distancia: '92 m', tiempo: '1 min', avisos: [], destino: edificio });

    assert.equal(els['p5-destino'].textContent, 'Destino: DICI'); // no repite el nombre
    els['p5-ver-detalle'].manejadores.click();
    assert.deepEqual(recibidos, [{ edificio_id: 7, sala_id: null }]);
});

test('si el destino no es un edificio, no se ofrece el detalle', () => {
    const { vista, els, recibidos } = armarVista();
    const punto = { tipo: 'node', id: 3, nombre: 'Vereda norte', edificio: null, sala: null };
    vista.mostrarResumen({ distancia: '20 m', tiempo: '1 min', avisos: [], destino: punto });

    assert.equal(els['p5-ver-detalle'].hidden, true);
    els['p5-ver-detalle'].manejadores.click();
    assert.deepEqual(recibidos, []);
});

test('la vista lista los avisos y los oculta si no hay', () => {
    const { vista, els } = armarVista();
    vista.mostrarResumen({ distancia: '1 m', tiempo: '1 min', avisos: [{ title: 'Obras', body: 'Cerrado' }, { title: 'Aviso' }], destino: null });

    assert.equal(els['p6-avisos'].hidden, false);
    assert.deepEqual(els['p6-avisos'].children.map((li) => li.textContent), ['Obras: Cerrado', 'Aviso']);

    vista.mostrarResumen({ distancia: '1 m', tiempo: '1 min', avisos: [], destino: null });
    assert.equal(els['p6-avisos'].hidden, true);
});

test('un mensaje oculta el resumen y viceversa', () => {
    const { vista, els } = armarVista();
    vista.mostrarMensaje('No hay ruta', 'error');
    assert.equal(els['p5-mensaje'].hidden, false);
    assert.equal(els['p5-mensaje'].dataset.tipo, 'error');
    assert.equal(els['p5-resumen'].hidden, true);

    vista.mostrarResumen({ distancia: '1 m', tiempo: '1 min', avisos: [], destino: null });
    assert.equal(els['p5-mensaje'].hidden, true);
    assert.equal(els['p5-resumen'].hidden, false);
});
