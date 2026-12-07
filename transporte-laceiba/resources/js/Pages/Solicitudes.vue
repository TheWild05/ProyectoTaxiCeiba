<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import api from '../plugins/axios';

const router = useRouter();
const token = localStorage.getItem('token');

// Centro de La Ceiba
const CENTRO = [15.7835, -86.7822];

let mapa = null;
let marcasViajes = [];
let marcaOrigen = null;
let marcaDestino = null;
let capaRuta = null;
let temporizador = null;
let primeraCarga = true;

const contenedor = ref(null);
const solicitudes = ref([]);
const seleccionadaId = ref(null);
const panelAbierto = ref(true);
const cargando = ref(false);
const mensaje = ref(null);

const seleccionada = computed(() => {
    return solicitudes.value.find((s) => s.id === seleccionadaId.value) ?? null;
});

const crearMarca = (lat, lng, color, radio = 10) => {
    return L.circleMarker([lat, lng], {
        radius: radio,
        color: '#ffffff',
        weight: 3,
        fillColor: color,
        fillOpacity: 1,
    }).addTo(mapa);
};

const quitarSeleccion = () => {
    if (marcaOrigen) mapa.removeLayer(marcaOrigen);
    if (marcaDestino) mapa.removeLayer(marcaDestino);
    if (capaRuta) mapa.removeLayer(capaRuta);
    marcaOrigen = null;
    marcaDestino = null;
    capaRuta = null;
    seleccionadaId.value = null;
};

// Un punto naranja por cada viaje que busca conductor
const dibujarViajes = () => {
    marcasViajes.forEach((marca) => mapa.removeLayer(marca));
    marcasViajes = [];

    solicitudes.value.forEach((solicitud) => {
        if (solicitud.id === seleccionadaId.value) return;

        const marca = crearMarca(solicitud.origen_latitud, solicitud.origen_longitud, '#ef6c00', 8);
        marca.on('click', () => seleccionar(solicitud));
        marcasViajes.push(marca);
    });
};

const seleccionar = async (solicitud) => {
    quitarSeleccion();
    seleccionadaId.value = solicitud.id;
    dibujarViajes();

    marcaOrigen = crearMarca(solicitud.origen_latitud, solicitud.origen_longitud, '#2e7d32');
    marcaDestino = crearMarca(solicitud.destino_latitud, solicitud.destino_longitud, '#c62828');

    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${solicitud.origen_longitud},${solicitud.origen_latitud};${solicitud.destino_longitud},${solicitud.destino_latitud}?overview=full&geometries=geojson`;
        const respuesta = await fetch(url);
        const datos = await respuesta.json();

        // Si ya eligió otro viaje mientras cargaba, no se dibuja esta ruta
        if (seleccionadaId.value !== solicitud.id) return;

        // El servicio de rutas ajusta los puntos a la calle más cercana
        const [inicio, fin] = datos.waypoints;
        marcaOrigen.setLatLng([inicio.location[1], inicio.location[0]]);
        marcaDestino.setLatLng([fin.location[1], fin.location[0]]);

        capaRuta = L.geoJSON(datos.routes[0].geometry, {
            style: { color: '#1565c0', weight: 5 },
        }).addTo(mapa);
    } catch (e) {
        // Si el servicio de rutas no responde, se dibuja una línea recta
        if (seleccionadaId.value !== solicitud.id) return;

        capaRuta = L.polyline(
            [[solicitud.origen_latitud, solicitud.origen_longitud], [solicitud.destino_latitud, solicitud.destino_longitud]],
            { color: '#1565c0', weight: 4, dashArray: '8' },
        ).addTo(mapa);
        console.error(e);
    }

    mapa.fitBounds(capaRuta.getBounds(), {
        paddingTopLeft: [50, 150],
        paddingBottomRight: [50, 300],
    });
};

const cargarSolicitudes = async () => {
    cargando.value = primeraCarga;

    try {
        const respuesta = await api.get('/solicitudes', {
            headers: { Authorization: `Bearer ${token}` },
        });
        solicitudes.value = respuesta.data.solicitudes;
        mensaje.value = null;

        // Si el viaje elegido ya lo tomó otro conductor, se quita
        if (seleccionadaId.value && !seleccionada.value) {
            quitarSeleccion();
        }

        dibujarViajes();

        if (primeraCarga && solicitudes.value.length) {
            const puntos = solicitudes.value.map((s) => [s.origen_latitud, s.origen_longitud]);
            mapa.fitBounds(puntos, { paddingTopLeft: [50, 150], paddingBottomRight: [50, 300], maxZoom: 15 });
        }
    } catch (e) {
        mensaje.value = e.response?.data?.message ?? 'No fue posible cargar las solicitudes.';
        console.error(e);

        if (e.response?.status === 401) {
            router.push('/Login');
        }
    } finally {
        cargando.value = false;
        primeraCarga = false;
    }
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    mapa = L.map(contenedor.value, { minZoom: 12 }).setView(CENTRO, 14);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(mapa);

    cargarSolicitudes();

    // Se actualiza la lista cada 10 segundos
    temporizador = setInterval(cargarSolicitudes, 10000);
});

onBeforeUnmount(() => {
    clearInterval(temporizador);

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <v-main>
      <div class="pantalla">
        <div ref="contenedor" class="mapa"></div>

        <v-card class="panel-superior" elevation="6">
          <v-card-text>
            <v-alert
              v-if="mensaje"
              type="warning"
              density="compact"
              class="mb-3"
            >
              {{ mensaje }}
            </v-alert>

            <div v-if="seleccionada">
              <div class="fila">
                <span><strong>Origen:</strong> {{ seleccionada.origen_texto }}</span>
              </div>
              <div class="fila">
                <span><strong>Destino:</strong> {{ seleccionada.destino_texto }}</span>
              </div>
            </div>

            <p v-else>Toca un viaje para ver su recorrido.</p>

            <v-btn
              size="small"
              variant="text"
              to="/Inicio"
              class="mt-2"
            >
              Volver al inicio
            </v-btn>
          </v-card-text>
        </v-card>

        <div class="panel-inferior">
          <div class="cabecera" @click="panelAbierto = !panelAbierto">
            <div>
              <strong>Viajes buscando conductor</strong>
              <div class="texto-chico">
                {{ solicitudes.length }} {{ solicitudes.length === 1 ? 'viaje' : 'viajes' }}
              </div>
            </div>

            <v-btn size="small" variant="text">
              {{ panelAbierto ? 'Ocultar' : 'Mostrar' }}
            </v-btn>
          </div>

          <div v-if="panelAbierto" class="lista">
            <v-progress-linear v-if="cargando" indeterminate />

            <p v-else-if="!solicitudes.length" class="pa-4">
              No hay viajes buscando conductor por ahora.
            </p>

            <v-list v-else lines="three">
              <v-list-item
                v-for="solicitud in solicitudes"
                :key="solicitud.id"
                :active="solicitud.id === seleccionadaId"
                :title="'Origen: ' + solicitud.origen_texto"
                :subtitle="'Destino: ' + solicitud.destino_texto + ' (' + solicitud.distancia_km.toFixed(1) + ' km)'"
                @click="seleccionar(solicitud)"
              >
                <template #append>
                  <div class="derecha">
                    <div class="precio">L {{ solicitud.precio.toFixed(2) }}</div>
                    <div v-if="solicitud.distancia_conductor !== null" class="texto-chico">
                      a {{ solicitud.distancia_conductor }} km de ti
                    </div>
                  </div>
                </template>
              </v-list-item>
            </v-list>
          </div>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/solicitudes.css"></style>
