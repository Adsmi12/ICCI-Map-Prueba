// Pruebas de la lógica de ubicación. Ejecutar: node --test tests/js/
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { esLecturaValida, distanciaM } from '../../resources/js/ubicacion/lecturaGps.js';
import { UbicacionProvider } from '../../resources/js/ubicacion/UbicacionProvider.js';
import { GeolocationProvider } from '../../resources/js/ubicacion/GeolocationProvider.js';
import { OrigenManager, ESTADOS } from '../../resources/js/ubicacion/origen.js';

const lectura = (lat, lng, precision = 10, timestamp = 0) => ({ lat, lng, precision, timestamp });

test('descarta lecturas con precisión peor que 50 m', () => {
    assert.equal(esLecturaValida(lectura(-18.489, -70.299, 51)), false);
    assert.equal(esLecturaValida(lectura(-18.489, -70.299, 50)), true);
});

test('descarta saltos imposibles (más de 20 m en 1 s)', () => {
    const anterior = lectura(-18.489, -70.299, 10, 0);
    const salto = lectura(-18.490, -70.299, 10, 1000); // ~111 m en 1 s
    const paso = lectura(-18.48905, -70.299, 10, 5000); // ~5,5 m en 5 s
    assert.equal(esLecturaValida(salto, anterior), false);
    assert.equal(esLecturaValida(paso, anterior), true);
});

test('distanciaM: un grado de latitud son unos 111 km', () => {
    assert.ok(Math.abs(distanciaM({ lat: 0, lng: 0 }, { lat: 1, lng: 0 }) - 111195) < 100);
});

test('GeolocationProvider emite lecturas válidas y descarta las malas', () => {
    let callback;
    const geo = {
        watchPosition: (ok) => { callback = ok; return 7; },
        clearWatch: () => {},
    };
    const proveedor = new GeolocationProvider(geo);
    const recibidas = [];
    proveedor.alCambiar((l) => recibidas.push(l));
    proveedor.iniciar();

    callback({ coords: { latitude: -18.489, longitude: -70.299, accuracy: 12 }, timestamp: 0 });
    callback({ coords: { latitude: -18.489, longitude: -70.299, accuracy: 80 }, timestamp: 2000 });

    assert.equal(recibidas.length, 1);
    assert.equal(recibidas[0].precision, 12);
});

test('GeolocationProvider avisa si no hay geolocalización', () => {
    const proveedor = new GeolocationProvider(null);
    let error;
    proveedor.iniciar((e) => { error = e; });
    assert.equal(error.message, 'GEOLOCALIZACION_NO_DISPONIBLE');
});

// --- OrigenManager con proveedor y red simulados ---
class ProveedorFalso extends UbicacionProvider {
    iniciar() {}
}

const EVENTOS = [
    'campus:origen-cambiado', 'campus:origen-en-edificio',
    'campus:origen-precision-baja', 'campus:origen-fuera-campus',
];

function armar(respuestas) {
    const proveedor = new ProveedorFalso();
    const destino = new EventTarget();
    const eventos = [];
    for (const n of EVENTOS) {
        destino.addEventListener(n, (e) => eventos.push([n, e.detail]));
    }
    const fetchFn = async () => ({ json: async () => ({ ok: true, data: respuestas.shift() }) });
    const origen = new OrigenManager({ provider: proveedor, fetchFn, destino });
    origen.iniciar();

    return { proveedor, origen, eventos };
}

const esperar = () => new Promise((r) => setTimeout(r, 0));
const nodo = { id: 1, codigo: 'N01', nombre: 'Entrada' };
const base = { descartada: false, fuera_campus: false, requiere_confirmacion: false, edificio: null, nodo };

test('en el exterior, el GPS fija el origen en el nodo más cercano', async () => {
    const { proveedor, origen, eventos } = armar([base]);
    proveedor._emitir(lectura(-18.4894, -70.299));
    await esperar();
    assert.equal(origen.estado, ESTADOS.EXTERIOR);
    assert.deepEqual(eventos.map((e) => e[0]), ['campus:origen-cambiado']);
    assert.equal(eventos[0][1].nodo_id, 1);
    assert.equal(eventos[0][1].fuente, 'gps');
});

test('fuera del campus se ofrece origen manual y no se fija origen', async () => {
    const { proveedor, eventos } = armar([{ ...base, nodo: null, fuera_campus: true }]);
    proveedor._emitir(lectura(0, 0));
    await esperar();
    assert.deepEqual(eventos.map((e) => e[0]), ['campus:origen-fuera-campus']);
});

test('dentro de un edificio el origen es su entrada, se avisa y el GPS deja de moverlo', async () => {
    const dici = { id: 3, nombre: 'DICI' };
    const { proveedor, origen, eventos } = armar([{ ...base, edificio: dici }, base]);
    proveedor._emitir(lectura(-18.48925, -70.2985, 10, 0));
    await esperar();

    assert.equal(origen.estado, ESTADOS.EN_EDIFICIO);
    assert.deepEqual(eventos.map((e) => e[0]), ['campus:origen-cambiado', 'campus:origen-en-edificio']);
    assert.equal(eventos[0][1].fuente, 'gps-edificio');
    assert.deepEqual(eventos[1][1], { edificio: dici });

    // Con el origen fijo en el edificio, nuevas lecturas del GPS se ignoran.
    proveedor._emitir(lectura(-18.4894, -70.299, 10, 5000));
    await esperar();
    assert.equal(eventos.length, 2);
});

test('con precisión baja se fija el origen pero se avisa que puede no ser exacto', async () => {
    const { proveedor, origen, eventos } = armar([{ ...base, requiere_confirmacion: true }]);
    proveedor._emitir(lectura(-18.4894, -70.299, 40));
    await esperar();

    assert.equal(origen.estado, ESTADOS.EXTERIOR);
    assert.deepEqual(eventos.map((e) => e[0]), ['campus:origen-cambiado', 'campus:origen-precision-baja']);
});

test('el origen manual ignora el GPS hasta reanudarlo', async () => {
    const { proveedor, origen, eventos } = armar([base, base]);
    origen.fijarManual({ nodo_id: 9 });
    assert.equal(origen.estado, ESTADOS.MANUAL);
    assert.equal(eventos.at(-1)[1].fuente, 'manual');
    assert.equal(eventos.at(-1)[1].nodo_id, 9);

    proveedor._emitir(lectura(-18.4894, -70.299));
    await esperar();
    assert.equal(eventos.length, 1);

    origen.reanudarGps();
    proveedor._emitir(lectura(-18.4894, -70.299, 10, 9000));
    await esperar();
    assert.equal(eventos.length, 2);
});

test('si falla la red se conserva el último origen', async () => {
    const proveedor = new ProveedorFalso();
    const destino = new EventTarget();
    let eventos = 0;
    destino.addEventListener('campus:origen-cambiado', () => eventos++);
    const origen = new OrigenManager({ provider: proveedor, fetchFn: async () => { throw new Error('red'); }, destino });
    origen.iniciar();
    proveedor._emitir(lectura(-18.4894, -70.299));
    await esperar();
    assert.equal(eventos, 0);
});
