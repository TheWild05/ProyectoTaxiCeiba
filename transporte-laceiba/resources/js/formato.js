// Texto y estilo de cada estado de viaje
const ESTADOS = {
    buscando_conductor: { texto: 'Buscando conductor', clase: 'chip-espera' },
    esperando_respuesta: { texto: 'Esperando respuesta', clase: 'chip-espera' },
    solicitado: { texto: 'Buscando conductor', clase: 'chip-espera' },
    aceptado: { texto: 'Aceptado', clase: 'chip-activo' },
    en_camino: { texto: 'En camino', clase: 'chip-activo' },
    en_curso: { texto: 'En curso', clase: 'chip-activo' },
    finalizado: { texto: 'Finalizado', clase: 'chip-finalizado' },
    cancelado: { texto: 'Cancelado', clase: 'chip-cancelado' },
};

export const ESTADOS_ACTIVOS = ['solicitado', 'aceptado', 'en_camino', 'en_curso'];

export const textoEstado = (estado) => ESTADOS[estado]?.texto ?? estado;

export const claseEstado = (estado) => ESTADOS[estado]?.clase ?? 'chip-finalizado';

export const formatearMonto = (monto) => 'L ' + Number(monto ?? 0).toFixed(2);

// Fecha y hora en hora de Honduras. Ejemplo: 10 dic, 14:30
export const formatearFecha = (fecha) => {
    if (!fecha) return '';

    return new Date(fecha).toLocaleString('es-HN', {
        timeZone: 'America/Tegucigalpa',
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
};
