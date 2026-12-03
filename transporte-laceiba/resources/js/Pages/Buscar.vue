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
let marcaOrigen = null;
let marcaDestino = null;
let capaRuta = null;
let temporizador = null;

const contenedor = ref(null);
const modoOrigen = ref(null); // 'elegir' cuando quiere marcar el inicio a mano
const origen = ref(null);
const destino = ref(null);
const busqueda = ref('');
const resultados = ref([]);
const conductores = ref([]);
const ruta = ref(null);
const tarifa = ref(null);
const panelAbierto = ref(true);
const cargando = ref(false);
const localizando = ref(false);
const mensaje = ref(null);

const paso = computed(() => {
    if (!origen.value) return 'origen';
    if (!destino.value) return 'destino';
    return 'listo';
});

const mostrarBuscador = computed(() => {
    return (paso.value === 'origen' && modoOrigen.value === 'elegir')
        || paso.value === 'destino';
});

const textoBuscador = computed(() => {
    return paso.value === 'origen'
        ? 'Busca el punto de inicio'
        : '¿A dónde vas?';
});

const crearMarca = (lat, lng, color) => {
    return L.circleMarker([lat, lng], {
        radius: 10,
        color: '#ffffff',
        weight: 3,
        fillColor: color,
        fillOpacity: 1,
    }).addTo(mapa);
};

const quitarRuta = () => {
    if (capaRuta) {
        mapa.removeLayer(capaRuta);
        capaRuta = null;
    }
    ruta.value = null;
    tarifa.value = null;
};

const limpiarBusqueda = () => {
    busqueda.value = '';
    resultados.value = [];
};

const actualizarViaje = () => {
    if (!origen.value || !destino.value) return;
    mostrarRuta();
    cargarConductores();
};

const ponerOrigen = (lat, lng, texto) => {
    if (marcaOrigen) mapa.removeLayer(marcaOrigen);
    marcaOrigen = crearMarca(lat, lng, '#2e7d32');
    origen.value = { lat, lng, texto };
    mensaje.value = null;
    limpiarBusqueda();

    if (destino.value) {
        actualizarViaje();
    } else {
        mapa.setView([lat, lng], 15);
    }
};

const ponerDestino = (lat, lng, texto) => {
    if (marcaDestino) mapa.removeLayer(marcaDestino);
    marcaDestino = crearMarca(lat, lng, '#c62828');
    destino.value = { lat, lng, texto };
    mensaje.value = null;
    limpiarBusqueda();
    actualizarViaje();
};

const quitarOrigen = () => {
    if (marcaOrigen) mapa.removeLayer(marcaOrigen);
    marcaOrigen = null;
    origen.value = null;
    modoOrigen.value = null;
    conductores.value = [];
    quitarRuta();
};

const quitarDestino = () => {
    if (marcaDestino) mapa.removeLayer(marcaDestino);
    marcaDestino = null;
    destino.value = null;
    conductores.value = [];
    quitarRuta();
};

const usarUbicacionActual = () => {
    mensaje.value = null;

    if (!navigator.geolocation) {
        mensaje.value = 'Tu navegador no permite obtener la ubicación. Elige el punto de inicio.';
        modoOrigen.value = 'elegir';
        return;
    }

    localizando.value = true;

    navigator.geolocation.getCurrentPosition(
        (posicion) => {
            localizando.value = false;
            ponerOrigen(posicion.coords.latitude, posicion.coords.longitude, 'Mi ubicación actual');
        },
        () => {
            localizando.value = false;
            mensaje.value = 'No se pudo obtener tu ubicación. Elige el punto de inicio.';
            modoOrigen.value = 'elegir';
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
};

const alTocarMapa = (evento) => {
    const { lat, lng } = evento.latlng;

    if (paso.value === 'origen' && modoOrigen.value === 'elegir') {
        ponerOrigen(lat, lng, 'Punto marcado en el mapa');
    } else if (paso.value === 'destino') {
        ponerDestino(lat, lng, 'Punto marcado en el mapa');
    }
};

const buscarDireccion = async () => {
    const parametros = new URLSearchParams({
        q: busqueda.value + ', La Ceiba',
        format: 'json',
        limit: '5',
        countrycodes: 'hn',
        'accept-language': 'es',
        viewbox: '-86.90,15.85,-86.70,15.70',
        bounded: '1',
    });

    try {
        const respuesta = await fetch('https://nominatim.openstreetmap.org/search?' + parametros);
        resultados.value = await respuesta.json();

        if (!resultados.value.length) {
            mensaje.value = 'No encontramos esa dirección. Puedes tocar el mapa para marcarla.';
        }
    } catch (e) {
        mensaje.value = 'No fue posible buscar direcciones.';
        console.error(e);
    }
};

// Espera a que deje de escribir
const alEscribir = () => {
    clearTimeout(temporizador);
    resultados.value = [];
    mensaje.value = null;

    if (busqueda.value.trim().length < 3) return;

    temporizador = setTimeout(buscarDireccion, 700);
};

const elegirResultado = (lugar) => {
    const lat = parseFloat(lugar.lat);
    const lng = parseFloat(lugar.lon);

    if (paso.value === 'origen') {
        ponerOrigen(lat, lng, lugar.display_name);
    } else {
        ponerDestino(lat, lng, lugar.display_name);
    }
};

const mostrarRuta = async () => {
    quitarRuta();

    const o = origen.value;
    const d = destino.value;

    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${o.lng},${o.lat};${d.lng},${d.lat}?overview=full&geometries=geojson`;
        const respuesta = await fetch(url);
        const datos = await respuesta.json();
        const camino = datos.routes[0];

        capaRuta = L.geoJSON(camino.geometry, {
            style: { color: '#1565c0', weight: 5 },
        }).addTo(mapa);

        ruta.value = {
            km: Math.max(0.1, Number((camino.distance / 1000).toFixed(2))),
            minutos: Math.round(camino.duration / 60),
        };
    } catch (e) {
        // Si el servicio de rutas no responde, se dibuja una línea recta
        capaRuta = L.polyline([[o.lat, o.lng], [d.lat, d.lng]], {
            color: '#1565c0',
            weight: 4,
            dashArray: '8',
        }).addTo(mapa);

        ruta.value = {
            km: Math.max(0.1, Number((mapa.distance([o.lat, o.lng], [d.lat, d.lng]) / 1000).toFixed(2))),
            minutos: null,
        };
        console.error(e);
    }

    cargarTarifa();

    mapa.fitBounds(capaRuta.getBounds(), {
        paddingTopLeft: [50, 220],
        paddingBottomRight: [50, 300],
    });
};

const cargarTarifa = async () => {
    try {
        const respuesta = await api.get('/tarifa', {
            params: { distancia_km: ruta.value.km },
            headers: { Authorization: `Bearer ${token}` },
        });
        tarifa.value = respuesta.data;
    } catch (e) {
        tarifa.value = null;
        mensaje.value = e.response?.data?.message ?? 'No fue posible calcular la tarifa.';
        console.error(e);

        if (e.response?.status === 401) {
            router.push('/Login');
        }
    }
};

const cargarConductores = async () => {
    cargando.value = true;

    try {
        const respuesta = await api.get('/conductores', {
            params: { lat: origen.value.lat, lng: origen.value.lng },
            headers: { Authorization: `Bearer ${token}` },
        });
        conductores.value = respuesta.data.conductores;
    } catch (e) {
        conductores.value = [];
        mensaje.value = 'No fue posible cargar los conductores.';
        console.error(e);

        if (e.response?.status === 401) {
            router.push('/Login');
        }
    } finally {
        cargando.value = false;
    }
};

const descripcionVehiculo = (conductor) => {
    const v = conductor.vehiculo;

    if (!v) return 'Sin vehículo registrado';

    return `${v.marca} ${v.modelo} - ${v.color} - Placa ${v.placa}`;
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

    mapa.on('click', alTocarMapa);
});

onBeforeUnmount(() => {
    clearTimeout(temporizador);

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

            <div v-if="origen" class="fila">
              <span><strong>Inicio:</strong> {{ origen.texto }}</span>
              <v-btn size="small" variant="text" @click="quitarOrigen">
                Cambiar
              </v-btn>
            </div>

            <div v-if="destino" class="fila">
              <span><strong>Destino:</strong> {{ destino.texto }}</span>
              <v-btn size="small" variant="text" @click="quitarDestino">
                Cambiar
              </v-btn>
            </div>

            <div v-if="paso === 'origen' && !modoOrigen">
              <p class="mb-2">¿Dónde empieza tu viaje?</p>

              <v-btn
                block
                color="primary"
                class="mb-2"
                :loading="localizando"
                @click="usarUbicacionActual"
              >
                Usar mi ubicación actual
              </v-btn>

              <v-btn
                block
                variant="outlined"
                @click="modoOrigen = 'elegir'"
              >
                Elegir punto de inicio
              </v-btn>
            </div>

            <div v-if="mostrarBuscador">
              <v-text-field
                v-model="busqueda"
                :label="textoBuscador"
                hint="Escribe una dirección o toca el mapa"
                persistent-hint
                density="compact"
                @update:model-value="alEscribir"
              />

              <v-list v-if="resultados.length" density="compact">
                <v-list-item
                  v-for="lugar in resultados"
                  :key="lugar.place_id"
                  :title="lugar.display_name"
                  @click="elegirResultado(lugar)"
                />
              </v-list>
            </div>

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

        <div v-if="paso === 'listo'" class="panel-inferior">
          <div class="cabecera" @click="panelAbierto = !panelAbierto">
            <div>
              <strong>Conductores disponibles</strong>
              <div v-if="ruta" class="texto-chico">
                Recorrido: {{ ruta.km.toFixed(1) }} km<span v-if="ruta.minutos">, unos {{ ruta.minutos }} min</span>
              </div>
              <div v-if="tarifa" class="precio">
                Tarifa estimada: L {{ Number(tarifa.precio).toFixed(2) }}
              </div>
            </div>

            <v-btn size="small" variant="text">
              {{ panelAbierto ? 'Ocultar' : 'Mostrar' }}
            </v-btn>
          </div>

          <div v-if="panelAbierto" class="lista">
            <v-progress-linear v-if="cargando" indeterminate />

            <p v-else-if="!conductores.length" class="pa-4">
              No hay conductores disponibles por ahora.
            </p>

            <v-list v-else lines="two">
              <v-list-item
                v-for="conductor in conductores"
                :key="conductor.id"
                :title="conductor.nombre"
                :subtitle="descripcionVehiculo(conductor)"
              >
                <template #append>
                  <span class="texto-chico">a {{ conductor.distancia_km }} km</span>
                </template>
              </v-list-item>
            </v-list>
          </div>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/buscar.css"></style>
