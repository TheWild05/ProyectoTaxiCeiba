import api from './plugins/axios';
import { mensajeError } from './errores';

// El backend solo ofrece viajes a conductores que mandaron su ubicación
// en los últimos 5 minutos. Se manda cada 30 segundos para no quedar fuera
const CADA_SEGUNDOS = 30;

let vigilante = null;
let temporizador = null;
let ultima = null;

const enviar = () => {
    return api.patch('/conductor/ubicacion', {
        latitud: ultima.lat,
        longitud: ultima.lng,
    }, {
        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    });
};

export const ultimaUbicacion = () => ultima;

// alCambiar recibe { lat, lng }. alFallar recibe un mensaje y, si fue la API, el error
export const empezarUbicacion = (alCambiar, alFallar) => {
    detenerUbicacion();

    const mandar = () => {
        if (!ultima) return;

        enviar().catch((e) => alFallar(mensajeError(e, 'No fue posible enviar tu ubicación.'), e));
    };

    if (navigator.geolocation) {
        let primeraVez = true;

        vigilante = navigator.geolocation.watchPosition(
            (posicion) => {
                ultima = { lat: posicion.coords.latitude, lng: posicion.coords.longitude };
                alCambiar(ultima);

                if (primeraVez) {
                    primeraVez = false;
                    mandar();
                }
            },
            () => alFallar('No se pudo obtener tu ubicación. Actívala o toca el mapa para marcar dónde estás.'),
            { enableHighAccuracy: true, maximumAge: 15000 },
        );
    } else {
        alFallar('Tu navegador no permite obtener la ubicación. Toca el mapa para marcar dónde estás.');
    }

    // Si ya se conocía la ubicación de otra pantalla, se usa de una vez
    if (ultima) {
        alCambiar(ultima);
        mandar();
    }

    temporizador = setInterval(mandar, CADA_SEGUNDOS * 1000);
};

// Cuando el GPS no funciona, el conductor marca su posición tocando el mapa
export const marcarUbicacion = (lat, lng) => {
    ultima = { lat, lng };
    return enviar();
};

export const detenerUbicacion = () => {
    if (vigilante !== null) navigator.geolocation.clearWatch(vigilante);

    clearInterval(temporizador);
    vigilante = null;
    temporizador = null;
};
