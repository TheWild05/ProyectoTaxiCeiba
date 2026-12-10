<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import BarraApp from '../components/BarraApp.vue';
import { mensajeError, sesionVencida } from '../errores';
import { ESTADOS_ACTIVOS, formatearMonto } from '../formato';
import {
    COLORES, crearMapa, crearMarca, dentroDeZona, dibujarRuta,
    distanciaRecta, pedirRuta,
} from '../mapa';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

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
const cupon = ref('');
const cuponAplicado = ref(null);
const cargandoConductores = ref(false);
const cargandoTarifa = ref(false);
const localizando = ref(false);
const pidiendo = ref(false);
const mensaje = ref(null);
const error = ref(null);
const tieneViajeActivo = ref(false);
const sinTarjeta = ref(false);
const viajeActivo = ref(null);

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
    return paso.value === 'origen' ? 'Punto de inicio' : '¿A dónde vas?';
});

const textoConductores = computed(() => {
    if (cargandoConductores.value) return 'Buscando...';
    if (!conductores.value.length) return 'Ninguno por ahora';

    const cantidad = conductores.value.length;
    const masCercano = conductores.value[0].distancia_km;

    return `${cantidad} (el más cercano a ${masCercano} km)`;
});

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

// Solo se aceptan puntos dentro de la zona de servicio
const revisarZona = (lat, lng) => {
    if (dentroDeZona(lat, lng)) return true;

    mensaje.value = 'Ese punto está fuera de la zona de servicio. Por ahora solo atendemos La Ceiba.';
    return false;
};

const ponerOrigen = (lat, lng, texto) => {
    if (!revisarZona(lat, lng)) return;

    if (marcaOrigen) mapa.removeLayer(marcaOrigen);
    marcaOrigen = crearMarca(mapa, lat, lng, COLORES.origen);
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
    if (!revisarZona(lat, lng)) return;

    if (marcaDestino) mapa.removeLayer(marcaDestino);
    marcaDestino = crearMarca(mapa, lat, lng, COLORES.destino);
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
            modoOrigen.value = 'elegir';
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
    } catch {
        mensaje.value = 'No fue posible buscar direcciones. Puedes tocar el mapa para marcarla.';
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
    const camino = await pedirRuta(o, d);

    // Si eligió otro punto mientras cargaba, no se dibuja esta ruta
    if (origen.value !== o || destino.value !== d) return;

    capaRuta = dibujarRuta(mapa, o, d, camino);

    ruta.value = {
        km: Math.max(0.1, Number((camino ? camino.km : distanciaRecta(mapa, o, d)).toFixed(2))),
        minutos: camino ? Math.max(1, camino.minutos) : null,
    };

    mapa.fitBounds(capaRuta.getBounds(), { padding: [40, 40] });

    cargarTarifa();
};

const cargarTarifa = async () => {
    cargandoTarifa.value = true;
    error.value = null;

    const parametros = { distancia_km: ruta.value.km };

    if (ruta.value.minutos) parametros.minutos = ruta.value.minutos;
    if (cuponAplicado.value) parametros.codigo = cuponAplicado.value;

    try {
        const respuesta = await api.get('/tarifa', { params: parametros, ...encabezados });
        tarifa.value = respuesta.data;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        // Si el cupón no sirve se avisa y se vuelve a calcular sin cupón
        if (e.response?.status === 422 && cuponAplicado.value) {
            error.value = mensajeError(e, 'El cupón no es válido.');
            cuponAplicado.value = null;
            cargarTarifa();
            return;
        }

        tarifa.value = null;
        error.value = mensajeError(e, 'No fue posible calcular la tarifa.');
    } finally {
        cargandoTarifa.value = false;
    }
};

const aplicarCupon = () => {
    if (!cupon.value.trim()) return;

    cuponAplicado.value = cupon.value.trim().toUpperCase();
    cargarTarifa();
};

const quitarCupon = () => {
    cupon.value = '';
    cuponAplicado.value = null;
    cargarTarifa();
};

const cargarConductores = async () => {
    cargandoConductores.value = true;

    try {
        const respuesta = await api.get('/conductores', {
            params: { lat: origen.value.lat, lng: origen.value.lng },
            ...encabezados,
        });
        conductores.value = respuesta.data.conductores;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        conductores.value = [];
        error.value = mensajeError(e, 'No fue posible consultar los conductores cercanos.');
    } finally {
        cargandoConductores.value = false;
    }
};

const pedirViaje = async () => {
    if (!dentroDeZona(origen.value.lat, origen.value.lng) || !dentroDeZona(destino.value.lat, destino.value.lng)) {
        mensaje.value = 'El viaje debe empezar y terminar dentro de La Ceiba.';
        return;
    }

    pidiendo.value = true;
    error.value = null;
    tieneViajeActivo.value = false;
    sinTarjeta.value = false;

    const datos = {
        origen_texto: origen.value.texto.slice(0, 200),
        origen_latitud: origen.value.lat,
        origen_longitud: origen.value.lng,
        destino_texto: destino.value.texto.slice(0, 200),
        destino_latitud: destino.value.lat,
        destino_longitud: destino.value.lng,
        distancia_km: ruta.value.km,
    };

    if (ruta.value.minutos) datos.minutos = ruta.value.minutos;
    if (cuponAplicado.value) datos.codigo = cuponAplicado.value;

    try {
        const respuesta = await api.post('/viajes', datos, encabezados);
        router.push('/EsperaViaje?id=' + respuesta.data.viaje.id);
    } catch (e) {
        if (sesionVencida(e, router)) return;

        tieneViajeActivo.value = e.response?.status === 409;
        sinTarjeta.value = e.response?.data?.sin_tarjeta === true;
        error.value = mensajeError(e, 'No fue posible pedir el viaje.');
    } finally {
        pidiendo.value = false;
    }
};

// Si el pasajero ya tiene un viaje en curso se le avisa arriba del mapa
const buscarViajeActivo = async () => {
    try {
        const respuesta = await api.get('/viajes', encabezados);
        viajeActivo.value = respuesta.data.find((v) => ESTADOS_ACTIVOS.includes(v.estado)) ?? null;
    } catch (e) {
        sesionVencida(e, router);
    }
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    mapa = crearMapa(contenedor.value);
    mapa.on('click', alTocarMapa);

    buscarViajeActivo();
});

onBeforeUnmount(() => {
    clearTimeout(temporizador);

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <BarraApp />


    <v-main>
      <div ref="contenedor" class="mapa"></div>

      <div class="contenido">
        <div v-if="viajeActivo" class="aviso tarjeta">
          <span>Tienes un viaje en curso.</span>
          <v-btn size="small" variant="outlined" color="oscuro" :to="`/EsperaViaje?id=${viajeActivo.id}`">
            Ver viaje
          </v-btn>
        </div>

        <v-alert v-if="error" color="error" class="mb-3">
          {{ error }}
          <div v-if="tieneViajeActivo" class="mt-2">
            <v-btn size="small" variant="outlined" to="/EsperaViaje">Ver mi viaje</v-btn>
          </div>
          <div v-if="sinTarjeta" class="mt-2">
            <v-btn size="small" variant="outlined" to="/Tarjetas">Agregar tarjeta</v-btn>
          </div>
        </v-alert>

        <v-alert v-if="mensaje" color="warning" class="mb-3">
          {{ mensaje }}
        </v-alert>

        <div v-if="origen" class="fila">
          <span><span class="punto punto-origen"></span><strong>Inicio:</strong> {{ origen.texto }}</span>
          <v-btn size="small" variant="text" color="oscuro" @click="quitarOrigen">Cambiar</v-btn>
        </div>

        <div v-if="destino" class="fila">
          <span><span class="punto punto-destino"></span><strong>Destino:</strong> {{ destino.texto }}</span>
          <v-btn size="small" variant="text" color="oscuro" @click="quitarDestino">Cambiar</v-btn>
        </div>

        <div v-if="paso === 'origen' && !modoOrigen">
          <p class="mb-3">¿Dónde empieza tu viaje?</p>

          <v-btn
            block
            variant="outlined"
            color="oscuro"
            class="mb-2"
            :loading="localizando"
            @click="usarUbicacionActual"
          >
            Usar mi ubicación actual
          </v-btn>

          <v-btn block variant="text" color="oscuro" @click="modoOrigen = 'elegir'">
            Elegir punto de inicio
          </v-btn>
        </div>

        <div v-if="mostrarBuscador" class="mt-2">
          <v-text-field
            v-model="busqueda"
            :label="textoBuscador"
            hint="Escribe una dirección o toca el mapa"
            persistent-hint
            density="compact"
            @update:model-value="alEscribir"
          />

          <v-list v-if="resultados.length" density="compact" class="tarjeta mt-2">
            <v-list-item
              v-for="lugar in resultados"
              :key="lugar.place_id"
              :title="lugar.display_name"
              @click="elegirResultado(lugar)"
            />
          </v-list>
        </div>

        <div v-if="paso === 'listo'" class="resumen tarjeta">
          <div class="fila">
            <span class="texto-secundario">Recorrido</span>
            <span v-if="ruta">{{ ruta.km.toFixed(1) }} km<span v-if="ruta.minutos">, unos {{ ruta.minutos }} min</span></span>
            <span v-else>Calculando...</span>
          </div>

          <div class="fila">
            <span class="texto-secundario">Conductores cerca</span>
            <span>{{ textoConductores }}</span>
          </div>

          <p v-if="!cargandoConductores && !conductores.length" class="texto-secundario mb-2">
            Puedes pedir el viaje igual y seguiremos buscando un conductor.
          </p>

          <v-progress-linear v-if="cargandoTarifa" indeterminate color="oscuro" class="mb-2" />

          <div v-if="tarifa">
            <div v-if="tarifa.descuento > 0" class="fila">
              <span class="texto-secundario">Precio sin descuento</span>
              <span>{{ formatearMonto(tarifa.precio) }}</span>
            </div>

            <div v-if="tarifa.descuento > 0" class="fila">
              <span class="texto-secundario">Cupón {{ cuponAplicado }}</span>
              <span>- {{ formatearMonto(tarifa.descuento) }}</span>
            </div>

            <div class="fila">
              <span>
                <strong>Total a pagar</strong>
                <span v-if="tarifa.nocturno" class="chip chip-espera ml-2">Tarifa nocturna</span>
              </span>
              <span class="monto precio">{{ formatearMonto(tarifa.precio_final) }}</span>
            </div>
          </div>

          <div class="cupon">
            <v-text-field
              v-model="cupon"
              label="Cupón (opcional)"
              density="compact"
              hide-details
              :disabled="!!cuponAplicado"
            />
            <v-btn
              v-if="!cuponAplicado"
              variant="outlined"
              color="oscuro"
              :disabled="!cupon.trim() || !ruta"
              @click="aplicarCupon"
            >
              Aplicar
            </v-btn>
            <v-btn v-else variant="text" color="oscuro" @click="quitarCupon">
              Quitar
            </v-btn>
          </div>

          <v-btn
            block
            size="large"
            color="primary"
            :loading="pidiendo"
            :disabled="!tarifa || cargandoTarifa"
            @click="pedirViaje"
          >
            Pedir viaje
          </v-btn>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/buscar.css"></style>
