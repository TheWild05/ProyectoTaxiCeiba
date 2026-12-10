<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearFecha } from '../formato';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

const notificaciones = ref([]);
const sinLeer = ref(0);
const pagina = ref(1);
const hayMas = ref(false);
const cargando = ref(true);
const cargandoMas = ref(false);
const error = ref(null);

const cargarNotificaciones = async (numeroPagina = 1) => {
    error.value = null;

    try {
        const respuesta = await api.get('/notificaciones', {
            params: { page: numeroPagina },
            ...encabezados,
        });

        const lista = respuesta.data.notificaciones;

        notificaciones.value = numeroPagina === 1 ? lista.data : [...notificaciones.value, ...lista.data];
        sinLeer.value = respuesta.data.sin_leer;
        pagina.value = lista.current_page;
        hayMas.value = lista.current_page < lista.last_page;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar las notificaciones.');
    } finally {
        cargando.value = false;
        cargandoMas.value = false;
    }
};

const cargarMas = () => {
    cargandoMas.value = true;
    cargarNotificaciones(pagina.value + 1);
};

const marcarTodas = async () => {
    try {
        await api.patch('/notificaciones/leer-todas', {}, encabezados);
        await cargarNotificaciones();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible marcar las notificaciones.');
    }
};

// Al tocar una notificación se marca como leída y se abre el viaje
const abrir = async (notificacion) => {
    if (!notificacion.read_at) {
        try {
            await api.patch(`/notificaciones/${notificacion.id}/leer`, {}, encabezados);
        } catch (e) {
            if (sesionVencida(e, router)) return;
        }
    }

    const idViaje = notificacion.data.viaje_id;

    if (!idViaje) {
        cargarNotificaciones();
        return;
    }

    const viajeActivo = ['aceptado', 'llegada'].includes(notificacion.data.evento);
    router.push(viajeActivo ? '/EsperaViaje?id=' + idViaje : '/MisViajes');
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    cargarNotificaciones();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Notificaciones</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Inicio">Inicio</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <template v-else>
          <div class="fila">
            <span class="texto-secundario">
              {{ sinLeer === 1 ? '1 sin leer' : sinLeer + ' sin leer' }}
            </span>
            <v-btn v-if="sinLeer" size="small" variant="outlined" color="oscuro" @click="marcarTodas">
              Marcar todas como leídas
            </v-btn>
          </div>

          <p v-if="!notificaciones.length && !error" class="texto-secundario mt-4">
            No tienes notificaciones.
          </p>

          <div
            v-for="notificacion in notificaciones"
            :key="notificacion.id"
            :class="['aviso', 'tarjeta', { 'sin-leer': !notificacion.read_at }]"
            @click="abrir(notificacion)"
          >
            <div>{{ notificacion.data.mensaje }}</div>
            <div class="texto-secundario">{{ formatearFecha(notificacion.created_at) }}</div>
          </div>

          <v-btn
            v-if="hayMas"
            block
            variant="text"
            color="oscuro"
            :loading="cargandoMas"
            @click="cargarMas"
          >
            Cargar más
          </v-btn>
        </template>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/notificaciones.css"></style>
