<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { ESTADOS_ACTIVOS } from '../formato';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

const usuario = ref(null);
const viajeActivo = ref(null);
const sinLeer = ref(0);
const cargando = ref(true);
const error = ref(null);

// Para el pasajero: si tiene un viaje activo y cuántas notificaciones no ha leído
const cargarPasajero = async () => {
    const [viajes, notificaciones] = await Promise.all([
        api.get('/viajes', encabezados),
        api.get('/notificaciones', encabezados),
    ]);

    viajeActivo.value = viajes.data.find((v) => ESTADOS_ACTIVOS.includes(v.estado)) ?? null;
    sinLeer.value = notificaciones.data.sin_leer;
};

const cargarDatos = async () => {
    error.value = null;

    try {
        const respuesta = await api.get('/profile', encabezados);
        usuario.value = respuesta.data.usuario;

        if (usuario.value.rol === 'pasajero') await cargarPasajero();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar tus datos.');
    } finally {
        cargando.value = false;
    }
};

const cerrarSesion = async () => {
    try {
        await api.post('/logout', {}, encabezados);
    } catch {
        // Aunque falle, se borra la sesión del navegador
    }

    localStorage.removeItem('token');
    localStorage.removeItem('disponible');
    router.push('/Login');
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    cargarDatos();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Transporte La Ceiba</v-app-bar-title>
      <template #append>
        <v-btn variant="text" @click="cerrarSesion">Salir</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <template v-else-if="usuario">
          <p class="saludo">Hola, {{ usuario.nombre }}</p>
          <p class="texto-secundario mb-4">{{ usuario.email ?? usuario.telefono }}</p>

          <template v-if="usuario.rol === 'pasajero'">
            <div v-if="viajeActivo" class="aviso tarjeta">
              <span>Tienes un viaje en curso.</span>
              <v-btn size="small" variant="outlined" color="oscuro" :to="`/EsperaViaje?id=${viajeActivo.id}`">
                Ver viaje
              </v-btn>
            </div>

            <v-btn v-else block size="large" color="primary" class="mb-4" to="/Buscar">
              Pedir viaje
            </v-btn>

            <div class="menu">
              <v-btn variant="outlined" color="oscuro" to="/MisViajes">Mis viajes</v-btn>
              <v-btn variant="outlined" color="oscuro" to="/Tarjetas">Pagos</v-btn>
              <v-btn variant="outlined" color="oscuro" to="/Notificaciones">
                Avisos
                <span v-if="sinLeer > 0" class="contador">{{ sinLeer }}</span>
              </v-btn>
              <v-btn variant="outlined" color="oscuro" to="/Reclamos">Reclamos</v-btn>
            </div>
          </template>

          <v-btn v-else-if="usuario.rol === 'conductor'" block size="large" color="primary" to="/InicioConductor">
            Ir a mi panel de conductor
          </v-btn>
        </template>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/inicio.css"></style>
