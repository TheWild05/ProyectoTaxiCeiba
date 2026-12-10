<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { ESTADOS_ACTIVOS, claseEstado, formatearMonto, textoEstado } from '../formato';
import { COLORES, crearMapa, crearMarca, dibujarRuta, encuadrar, pedirRuta } from '../mapa';

const route = useRoute();
const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

let mapa = null;
let marcaConductor = null;
let temporizador = null;
let rutaDibujada = false;
let idViaje = null;

const contenedor = ref(null);
const viaje = ref(null);
const cargando = ref(true);
const sinViaje = ref(false);
const error = ref(null);
const dialogoCancelar = ref(false);
const cancelando = ref(false);

// Mientras busca conductor se muestra el detalle de la asignación
const estadoMostrado = computed(() => viaje.value?.estado_asignacion ?? viaje.value?.estado);

const puedeCancelar = computed(() => ['solicitado', 'aceptado', 'en_camino'].includes(viaje.value?.estado));

// El nombre y la placa solo se muestran cuando el conductor ya aceptó
const tieneConductor = computed(() => {
    return ['aceptado', 'en_camino', 'en_curso'].includes(viaje.value?.estado) && !!viaje.value.conductor;
});

const textoLlegada = computed(() => {
    const v = viaje.value;

    if (v.estado === 'en_camino' && v.llegada_en) return 'Tu conductor llegó al punto de recogida.';
    if (v.tiempo_estimado_llegada_minutos === null) return null;

    const minutos = Math.max(1, v.tiempo_estimado_llegada_minutos);

    if (v.objetivo_llegada === 'destino') return `Llegas a tu destino en unos ${minutos} min.`;

    return `Tu conductor llega en unos ${minutos} min (${v.distancia_restante_km} km).`;
});

const textoBusqueda = computed(() => {
    if (viaje.value.estado_asignacion === 'esperando_respuesta') {
        return 'Le ofrecimos tu viaje a un conductor cercano. Esperando su respuesta.';
    }
    return 'Estamos buscando un conductor cerca de ti.';
});

const dibujarMapa = async () => {
    const v = viaje.value;
    const origen = { lat: Number(v.origen_latitud), lng: Number(v.origen_longitud) };
    const destino = { lat: Number(v.destino_latitud), lng: Number(v.destino_longitud) };
    const ubicacion = tieneConductor.value ? v.conductor.ubicacion : null;

    // El conductor se mueve en cada consulta
    if (ubicacion) {
        const punto = [ubicacion.latitud, ubicacion.longitud];

        if (marcaConductor) {
            marcaConductor.setLatLng(punto);
        } else {
            marcaConductor = crearMarca(mapa, punto[0], punto[1], COLORES.conductor, 9);
            encuadrar(mapa, [punto, [origen.lat, origen.lng], [destino.lat, destino.lng]]);
        }
    } else if (marcaConductor) {
        mapa.removeLayer(marcaConductor);
        marcaConductor = null;
    }

    // El origen, el destino y la ruta se dibujan una sola vez
    if (rutaDibujada) return;
    rutaDibujada = true;

    crearMarca(mapa, origen.lat, origen.lng, COLORES.origen);
    crearMarca(mapa, destino.lat, destino.lng, COLORES.destino);

    const camino = await pedirRuta(origen, destino);
    dibujarRuta(mapa, origen, destino, camino);

    const puntos = [[origen.lat, origen.lng], [destino.lat, destino.lng]];
    if (marcaConductor) puntos.push(marcaConductor.getLatLng());
    encuadrar(mapa, puntos);
};

const cargarViaje = async () => {
    try {
        const respuesta = await api.get('/viajes/' + idViaje, encabezados);
        viaje.value = respuesta.data;
        error.value = null;
        dibujarMapa();

        // Cuando el viaje termina ya no hace falta seguir consultando
        if (!ESTADOS_ACTIVOS.includes(viaje.value.estado)) {
            clearInterval(temporizador);
        }
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible consultar tu viaje.');

        if (e.response?.status === 403 || e.response?.status === 404) {
            clearInterval(temporizador);
        }
    } finally {
        cargando.value = false;
    }
};

// Si no viene el número de viaje, se busca el viaje activo del pasajero
const buscarViajeActivo = async () => {
    try {
        const respuesta = await api.get('/viajes', encabezados);
        const activo = respuesta.data.find((v) => ESTADOS_ACTIVOS.includes(v.estado));

        return activo ? activo.id : null;
    } catch (e) {
        if (sesionVencida(e, router)) return null;

        error.value = mensajeError(e, 'No fue posible consultar tus viajes.');
        return null;
    }
};

const cancelarViaje = async () => {
    cancelando.value = true;

    try {
        await api.patch(`/viajes/${idViaje}/cancelar`, {}, encabezados);
        await cargarViaje();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cancelar el viaje.');
    } finally {
        cancelando.value = false;
        dialogoCancelar.value = false;
    }
};

onMounted(async () => {
    if (!token) {
        router.push('/Login');
        return;
    }

    mapa = crearMapa(contenedor.value);

    idViaje = route.query.id ?? await buscarViajeActivo();

    if (!idViaje) {
        sinViaje.value = !error.value;
        cargando.value = false;
        return;
    }

    await cargarViaje();

    // Se consulta cada 5 segundos para ver al conductor moverse
    if (viaje.value && ESTADOS_ACTIVOS.includes(viaje.value.estado)) {
        temporizador = setInterval(cargarViaje, 5000);
    }
});

onBeforeUnmount(() => {
    clearInterval(temporizador);

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Mi viaje</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Inicio">Inicio</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div ref="contenedor" class="mapa"></div>

      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">
          {{ error }}
        </v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="sinViaje">
          <p class="mb-3">No tienes un viaje activo.</p>
          <v-btn block color="primary" to="/Buscar">Pedir viaje</v-btn>
        </div>

        <div v-else-if="viaje">
          <div class="fila">
            <span :class="['chip', claseEstado(estadoMostrado)]">{{ textoEstado(estadoMostrado) }}</span>
            <span class="monto precio">{{ formatearMonto(viaje.precio) }}</span>
          </div>

          <div v-if="viaje.estado === 'solicitado'" class="mb-3">
            <p class="mb-2">{{ textoBusqueda }}</p>
            <v-progress-linear indeterminate color="secondary" />
          </div>

          <div v-if="tieneConductor" class="conductor tarjeta">
            <strong>{{ viaje.conductor.nombre }}</strong>
            <div v-if="viaje.vehiculo" class="texto-secundario">
              {{ viaje.vehiculo.marca }} {{ viaje.vehiculo.modelo }}, {{ viaje.vehiculo.color }}. Placa {{ viaje.vehiculo.placa }}
            </div>
            <p v-if="textoLlegada" class="mt-2">{{ textoLlegada }}</p>
            <p v-else class="texto-secundario mt-2">Esperando la ubicación del conductor.</p>
          </div>

          <div class="mb-1"><span class="punto punto-origen"></span>{{ viaje.origen_texto }}</div>
          <div class="mb-3"><span class="punto punto-destino"></span>{{ viaje.destino_texto }}</div>

          <div v-if="viaje.estado === 'finalizado'">
            <p class="mb-3">Tu viaje terminó. Gracias por viajar con nosotros.</p>
            <v-btn block color="primary" :to="`/CalificarViaje?id=${viaje.id}&volver=/MisViajes`">
              Calificar viaje
            </v-btn>
          </div>

          <div v-if="viaje.estado === 'cancelado'">
            <p class="mb-3">
              {{ viaje.cancelado_por === 'conductor' ? 'El conductor canceló el viaje.' : 'Cancelaste este viaje.' }}
            </p>
            <v-btn block color="primary" to="/Buscar">Pedir otro viaje</v-btn>
          </div>

          <v-btn
            v-if="tieneConductor"
            block
            variant="outlined"
            color="oscuro"
            class="mb-2"
            :to="`/CompartirViaje?id=${viaje.id}`"
          >
            Compartir viaje o emergencia
          </v-btn>

          <v-btn
            v-if="puedeCancelar"
            block
            variant="outlined"
            color="error"
            @click="dialogoCancelar = true"
          >
            Cancelar viaje
          </v-btn>
        </div>
      </div>

      <v-dialog v-model="dialogoCancelar" max-width="400">
        <v-card class="tarjeta">
          <v-card-title>¿Cancelar el viaje?</v-card-title>
          <v-card-text>Si el conductor ya va en camino, tendrá que regresar.</v-card-text>
          <v-card-actions>
            <v-spacer />
            <v-btn variant="text" color="oscuro" @click="dialogoCancelar = false">No, volver</v-btn>
            <v-btn color="error" :loading="cancelando" @click="cancelarViaje">Sí, cancelar</v-btn>
          </v-card-actions>
        </v-card>
      </v-dialog>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/esperaviaje.css"></style>
