<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearMonto } from '../formato';
import { COLORES, crearMapa, crearMarca, dibujarRuta, encuadrar, pedirRuta } from '../mapa';
import { detenerUbicacion, empezarUbicacion } from '../ubicacion';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

let mapa = null;
let marcaConductor = null;
let marcasViajes = [];
let capasSeleccion = [];
let consulta = null;
let reloj = null;

const contenedor = ref(null);
const solicitudes = ref([]);
const seleccionadaId = ref(null);
const cargando = ref(true);
const procesando = ref(null);
const tieneViajeActivo = ref(false);
const error = ref(null);
const aviso = ref(null);

const seleccionada = computed(() => solicitudes.value.find((s) => s.id === seleccionadaId.value) ?? null);

const quitarSeleccion = () => {
    capasSeleccion.forEach((capa) => mapa.removeLayer(capa));
    capasSeleccion = [];
    seleccionadaId.value = null;
};

// Un punto verde donde espera cada pasajero
const dibujarViajes = () => {
    marcasViajes.forEach((marca) => mapa.removeLayer(marca));
    marcasViajes = solicitudes.value.map((solicitud) => {
        const marca = crearMarca(mapa, solicitud.origen_latitud, solicitud.origen_longitud, COLORES.origen, 8);
        marca.on('click', () => seleccionar(solicitud));
        return marca;
    });
};

const seleccionar = async (solicitud) => {
    quitarSeleccion();
    seleccionadaId.value = solicitud.id;

    const origen = { lat: solicitud.origen_latitud, lng: solicitud.origen_longitud };
    const destino = { lat: solicitud.destino_latitud, lng: solicitud.destino_longitud };

    capasSeleccion.push(crearMarca(mapa, destino.lat, destino.lng, COLORES.destino));

    const camino = await pedirRuta(origen, destino);

    // Si eligió otra solicitud mientras cargaba, no se dibuja esta ruta
    if (seleccionadaId.value !== solicitud.id) return;

    capasSeleccion.push(dibujarRuta(mapa, origen, destino, camino));

    const puntos = [[origen.lat, origen.lng], [destino.lat, destino.lng]];
    if (marcaConductor) puntos.push(marcaConductor.getLatLng());
    encuadrar(mapa, puntos);
};

const cargarSolicitudes = async () => {
    try {
        const respuesta = await api.get('/solicitudes', encabezados);
        solicitudes.value = respuesta.data.solicitudes;
        error.value = null;

        // Si la oferta elegida venció o la tomó otro conductor, se quita
        if (seleccionadaId.value && !seleccionada.value) quitarSeleccion();

        dibujarViajes();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar las solicitudes.');

        if (e.response?.status === 403) clearInterval(consulta);
    } finally {
        cargando.value = false;
    }
};

// Cada oferta dura 30 segundos; el contador baja cada segundo
const contarSegundos = () => {
    solicitudes.value.forEach((solicitud) => {
        solicitud.segundos_restantes = Math.max(0, solicitud.segundos_restantes - 1);
    });

    const vigentes = solicitudes.value.filter((s) => s.segundos_restantes > 0);

    if (vigentes.length !== solicitudes.value.length) {
        solicitudes.value = vigentes;
        if (seleccionadaId.value && !seleccionada.value) quitarSeleccion();
        dibujarViajes();
    }
};

const aceptar = async (solicitud) => {
    procesando.value = solicitud.id;
    error.value = null;

    try {
        await api.patch(`/solicitudes/${solicitud.id}/aceptar`, {}, encabezados);
        router.push('/ViajeConductor');
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible aceptar el viaje.');
        await cargarSolicitudes();
    } finally {
        procesando.value = null;
    }
};

const rechazar = async (solicitud) => {
    procesando.value = solicitud.id;
    error.value = null;

    try {
        await api.patch(`/solicitudes/${solicitud.id}/rechazar`, {}, encabezados);
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible rechazar el viaje.');
    } finally {
        procesando.value = null;
        await cargarSolicitudes();
    }
};

const mostrarConductor = (punto) => {
    aviso.value = null;

    if (marcaConductor) {
        marcaConductor.setLatLng([punto.lat, punto.lng]);
    } else {
        marcaConductor = crearMarca(mapa, punto.lat, punto.lng, COLORES.conductor, 9);
        if (!seleccionadaId.value) mapa.setView([punto.lat, punto.lng], 14);
    }
};

const alFallarUbicacion = (mensaje, e) => {
    if (e && sesionVencida(e, router)) return;
    aviso.value = mensaje;
};

onMounted(async () => {
    if (!token) {
        router.push('/Login');
        return;
    }

    mapa = crearMapa(contenedor.value);
    empezarUbicacion(mostrarConductor, alFallarUbicacion);

    // Con un viaje en curso no se pueden aceptar otros
    try {
        const respuesta = await api.get('/conductor/viaje-actual', encabezados);
        tieneViajeActivo.value = !!respuesta.data.viaje;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible consultar tu viaje actual.');
        cargando.value = false;
        return;
    }

    if (tieneViajeActivo.value) {
        cargando.value = false;
        return;
    }

    await cargarSolicitudes();

    // Se buscan solicitudes nuevas cada 5 segundos
    consulta = setInterval(cargarSolicitudes, 5000);
    reloj = setInterval(contarSegundos, 1000);
});

onBeforeUnmount(() => {
    clearInterval(consulta);
    clearInterval(reloj);
    detenerUbicacion();

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Solicitudes</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/InicioConductor">Mi panel</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div ref="contenedor" class="mapa"></div>

      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>
        <v-alert v-if="aviso" color="warning" class="mb-3">{{ aviso }}</v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="tieneViajeActivo">
          <p class="mb-3">Tienes un viaje en curso. Termínalo antes de aceptar otro.</p>
          <v-btn block color="primary" to="/ViajeConductor">Continuar viaje</v-btn>
        </div>

        <div v-else-if="!solicitudes.length">
          <p class="mb-1">No tienes solicitudes por ahora.</p>
          <p class="texto-secundario">
            La lista se actualiza sola. Si no te llegan viajes, revisa en tu panel que estés disponible.
          </p>
        </div>

        <div
          v-for="solicitud in solicitudes"
          :key="solicitud.id"
          :class="['solicitud', 'tarjeta', { seleccionada: solicitud.id === seleccionadaId }]"
          @click="seleccionar(solicitud)"
        >
          <div class="fila">
            <span class="chip chip-espera">Responde en {{ solicitud.segundos_restantes }} s</span>
            <span class="monto precio">{{ formatearMonto(solicitud.precio) }}</span>
          </div>

          <div><span class="punto punto-origen"></span>{{ solicitud.origen_texto }}</div>
          <div class="mb-1"><span class="punto punto-destino"></span>{{ solicitud.destino_texto }}</div>

          <p class="texto-secundario mb-2">
            Viaje de {{ solicitud.distancia_km.toFixed(1) }} km.
            <template v-if="solicitud.distancia_conductor !== null">
              El pasajero está a {{ solicitud.distancia_conductor }} km de ti.
            </template>
          </p>

          <div class="acciones">
            <v-btn
              variant="outlined"
              color="oscuro"
              :disabled="procesando === solicitud.id"
              @click.stop="rechazar(solicitud)"
            >
              Rechazar
            </v-btn>
            <v-btn
              color="primary"
              :loading="procesando === solicitud.id"
              @click.stop="aceptar(solicitud)"
            >
              Aceptar
            </v-btn>
          </div>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/solicitudes.css"></style>
