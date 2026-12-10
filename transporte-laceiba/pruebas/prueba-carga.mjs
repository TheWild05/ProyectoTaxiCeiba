// Prueba de carga sencilla de pedir viaje.
// Uso: TOKEN=<token de un pasajero sin viaje activo> node pruebas/prueba-carga.mjs [cantidad]
// 1. Muchas consultas de tarifa al mismo tiempo.
// 2. Muchos pedidos de viaje al mismo tiempo con el mismo pasajero:
//    solo uno debe crearse (201) y los demás deben responder 409.
// Al final cancela el viaje creado para dejar la base como estaba.

const BASE = process.env.API ?? 'http://127.0.0.1:8000/api';
const TOKEN = process.env.TOKEN;
const CANTIDAD = Number(process.argv[2] ?? 20);

if (!TOKEN) {
    console.log('Falta la variable TOKEN con el token de un pasajero.');
    process.exit(1);
}

const encabezados = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    Authorization: `Bearer ${TOKEN}`,
};

// Del Parque Central al Muelle, dentro de la zona de servicio
const VIAJE = {
    origen_texto: 'Parque Central',
    origen_latitud: 15.7797,
    origen_longitud: -86.7925,
    destino_texto: 'Muelle',
    destino_latitud: 15.7836,
    destino_longitud: -86.7869,
    distancia_km: 0.9,
    minutos: 3,
};

const medir = async (nombre, peticiones) => {
    const inicio = performance.now();
    const respuestas = await Promise.all(peticiones.map(async (hacer) => {
        const antes = performance.now();
        const respuesta = await hacer();
        return { estado: respuesta.status, ms: performance.now() - antes, cuerpo: await respuesta.json() };
    }));
    const total = performance.now() - inicio;

    const conteo = {};
    respuestas.forEach((r) => { conteo[r.estado] = (conteo[r.estado] ?? 0) + 1; });

    const tiempos = respuestas.map((r) => r.ms).sort((a, b) => a - b);
    const promedio = tiempos.reduce((a, b) => a + b, 0) / tiempos.length;

    console.log(`\n${nombre}`);
    console.log(`  Peticiones: ${respuestas.length} en ${total.toFixed(0)} ms`);
    console.log(`  Respuestas por código: ${JSON.stringify(conteo)}`);
    console.log(`  Promedio ${promedio.toFixed(0)} ms, la más lenta ${tiempos[tiempos.length - 1].toFixed(0)} ms`);

    return respuestas;
};

const parametros = new URLSearchParams({ distancia_km: VIAJE.distancia_km, minutos: VIAJE.minutos });

await medir(
    `Tarifa (${CANTIDAD} consultas al mismo tiempo)`,
    Array.from({ length: CANTIDAD }, () => () => fetch(`${BASE}/tarifa?${parametros}`, { headers: encabezados })),
);

const pedidos = await medir(
    `Pedir viaje (${CANTIDAD} pedidos al mismo tiempo, mismo pasajero)`,
    Array.from({ length: CANTIDAD }, () => () => fetch(`${BASE}/viajes`, {
        method: 'POST',
        headers: encabezados,
        body: JSON.stringify(VIAJE),
    })),
);

const creados = pedidos.filter((r) => r.estado === 201);
const rechazados = pedidos.filter((r) => r.estado === 409);

console.log(`\n  Viajes creados: ${creados.length} (se espera 1)`);
console.log(`  Rechazados por viaje activo: ${rechazados.length} (se espera ${CANTIDAD - 1})`);
console.log(creados.length === 1 && rechazados.length === CANTIDAD - 1 ? '  Resultado: CORRECTO' : '  Resultado: REVISAR');

for (const creado of creados) {
    await fetch(`${BASE}/viajes/${creado.cuerpo.viaje.id}/cancelar`, { method: 'PATCH', headers: encabezados });
}
