<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearMonto } from '../formato';
import { COLORES, crearMapa, crearMarca } from '../mapa';
import { detenerUbicacion, empezarUbicacion, marcarUbicacion } from '../ubicacion';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

let mapa = null;
let marca = null;

const contenedor = ref(null);
const nombre = ref('');
const aprobado = ref(true);
// La API no dice si el conductor está disponible; se recuerda en el navegador y se vuelve a enviar
const disponible = ref(localStorage.getItem('disponible') === 'true');
const cambiando = ref(false);
const viajeActual = ref(null);
const gananciaHoy = ref(null);
const ubicacion = ref(null);
const cargando = ref(true);
const error = ref(null);
const aviso = ref(null);

const mostrarUbicacion = (punto) => {
    ubicacion.value = punto;
    aviso.value = null;

    if (marca) {
        marca.setLatLng([punto.lat, punto.lng]);
    } else {
        marca = crearMarca(mapa, punto.lat, punto.lng, COLORES.conductor, 9);
        mapa.setView([punto.lat, punto.lng], 15);
    }
};

const alFallarUbicacion = (mensaje, e) => {
    if (e && sesionVencida(e, router)) return;
    aviso.value = mensaje;
};

const cambiarDisponibilidad = async (valor) => {
    cambiando.value = true;
    error.value = null;

    try {
        const respuesta = await api.patch('/conductor/disponibilidad', { disponible: valor }, encabezados);

        disponible.value = respuesta.data.disponible;
        localStorage.setItem('disponible', String(disponible.value));

        if (disponible.value) {
            empezarUbicacion(mostrarUbicacion, alFallarUbicacion);
        } else {
            detenerUbicacion();
            aviso.value = null;
        }
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cambiar tu disponibilidad.');
    } finally {
        cambiando.value = false;
    }
};

// Si el GPS no funciona, el conductor puede marcar su posición en el mapa
const alTocarMapa = async (evento) => {
    if (!disponible.value) return;

    const { lat, lng } = evento.latlng;

    try {
        await marcarUbicacion(lat, lng);
        mostrarUbicacion({ lat, lng });
    } catch (e) {
        alFallarUbicacion(mensajeError(e, 'No fue posible enviar tu ubicación.'), e);
    }
};

const cargarDatos = async () => {
    try {
        const perfil = await api.get('/profile', encabezados);
        nombre.value = perfil.data.usuario.nombre;

        if (perfil.data.usuario.rol !== 'conductor') {
            router.push('/Inicio');
            return;
        }

        // Si la cuenta no está aprobada, esta consulta responde 403
        try {
            const respuesta = await api.get('/conductor/viaje-actual', encabezados);
            viajeActual.value = respuesta.data.viaje;
        } catch (e) {
            if (e.response?.status !== 403) throw e;
            aprobado.value = false;
            return;
        }

        const ganancias = await api.get('/conductor/ganancias', encabezados);
        gananciaHoy.value = ganancias.data.ganancias.dia;

        await cambiarDisponibilidad(disponible.value);
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar tu panel.');
    } finally {
        cargando.value = false;
    }
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    mapa = crearMapa(contenedor.value);
    mapa.on('click', alTocarMapa);

    cargarDatos();
});

onBeforeUnmount(() => {
    detenerUbicacion();

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Mi panel</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Inicio">Inicio</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div ref="contenedor" class="mapa"></div>

      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>
        <v-alert v-if="aviso" color="warning" class="mb-3">{{ aviso }}</v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="!aprobado" class="estado tarjeta">
          <strong>Tu cuenta está en revisión</strong>
          <p class="texto-secundario mt-1">
            Cuando un administrador apruebe tus documentos podrás ponerte disponible y recibir viajes.
          </p>
        </div>

        <template v-else>
          <p class="mb-3">Hola, {{ nombre }}</p>

          <div class="estado tarjeta">
            <v-switch
              :model-value="disponible"
              :loading="cambiando"
              :disabled="cambiando"
              label="Disponible para recibir viajes"
              color="oscuro"
              hide-details
              @update:model-value="cambiarDisponibilidad"
            />
            <p class="texto-secundario">
              <template v-if="!disponible">No recibirás solicitudes.</template>
              <template v-else-if="ubicacion">Estás recibiendo solicitudes. Tu ubicación se envía cada 30 segundos.</template>
              <template v-else>Buscando tu ubicación...</template>
            </p>
          </div>

          <v-btn v-if="viajeActual" block size="large" color="primary" class="mb-3" to="/ViajeConductor">
            Continuar viaje en curso
          </v-btn>

          <v-btn
            v-else
            block
            size="large"
            color="primary"
            class="mb-3"
            to="/Solicitudes"
            :disabled="!disponible"
          >
            Ver solicitudes
          </v-btn>

          <div class="fila tarjeta resumen">
            <span class="texto-secundario">Ganancias de hoy</span>
            <span class="monto">{{ formatearMonto(gananciaHoy) }}</span>
          </div>

          <div class="botones">
            <v-btn variant="outlined" color="oscuro" to="/Ganancias">Ganancias</v-btn>
            <v-btn variant="outlined" color="oscuro" to="/Retiros">Retiros</v-btn>
          </div>
        </template>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/inicioconductor.css"></style>
