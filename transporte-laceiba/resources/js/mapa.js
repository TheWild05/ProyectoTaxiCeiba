import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Centro de La Ceiba
export const CENTRO = [15.7835, -86.7822];

// Límites de la zona de servicio. Por ahora La Ceiba es la única zona
export const ZONA = {
    latitudMinima: 15.70,
    latitudMaxima: 15.85,
    longitudMinima: -86.90,
    longitudMaxima: -86.70,
};

export const COLORES = {
    origen: '#00A854',
    destino: '#EF6C00',
    conductor: '#0B3D20',
    ruta: '#1565C0',
};

export const dentroDeZona = (lat, lng) => {
    return lat >= ZONA.latitudMinima && lat <= ZONA.latitudMaxima
        && lng >= ZONA.longitudMinima && lng <= ZONA.longitudMaxima;
};

export const crearMapa = (contenedor) => {
    const mapa = L.map(contenedor, { minZoom: 12 }).setView(CENTRO, 14);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(mapa);

    return mapa;
};

export const crearMarca = (mapa, lat, lng, color, radio = 10) => {
    return L.circleMarker([lat, lng], {
        radius: radio,
        color: '#FFFFFF',
        weight: 3,
        fillColor: color,
        fillOpacity: 1,
    }).addTo(mapa);
};

// Pide la ruta por calles. Si el servicio no responde devuelve null
export const pedirRuta = async (origen, destino) => {
    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${origen.lng},${origen.lat};${destino.lng},${destino.lat}?overview=full&geometries=geojson`;
        const respuesta = await fetch(url);
        const datos = await respuesta.json();

        if (datos.code !== 'Ok') return null;

        return {
            geometria: datos.routes[0].geometry,
            km: datos.routes[0].distance / 1000,
            minutos: Math.round(datos.routes[0].duration / 60),
        };
    } catch {
        return null;
    }
};

// Dibuja la ruta por calles, o una línea recta punteada si no hubo ruta
export const dibujarRuta = (mapa, origen, destino, ruta, punteada = false) => {
    if (ruta) {
        return L.geoJSON(ruta.geometria, {
            style: { color: COLORES.ruta, weight: 5, dashArray: punteada ? '8' : null },
        }).addTo(mapa);
    }

    return L.polyline([[origen.lat, origen.lng], [destino.lat, destino.lng]], {
        color: COLORES.ruta,
        weight: 4,
        dashArray: '8',
    }).addTo(mapa);
};

// Distancia en línea recta, en km
export const distanciaRecta = (mapa, origen, destino) => {
    return mapa.distance([origen.lat, origen.lng], [destino.lat, destino.lng]) / 1000;
};

// Acerca el mapa para que se vean todos los puntos
export const encuadrar = (mapa, puntos) => {
    if (!puntos.length) return;

    if (puntos.length === 1) {
        mapa.setView(puntos[0], 15);
        return;
    }

    mapa.fitBounds(puntos, { padding: [40, 40], maxZoom: 16 });
};
