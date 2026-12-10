<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { ESTADOS_ACTIVOS, claseEstado, formatearFecha, formatearMonto, textoEstado } from '../formato';

const router = useRouter();
const token = localStorage.getItem('token');

const viajes = ref([]);
const cargando = ref(true);
const error = ref(null);

const cargarViajes = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const respuesta = await api.get('/viajes', {
            headers: { Authorization: `Bearer ${token}` },
        });
        viajes.value = respuesta.data;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar tus viajes.');
    } finally {
        cargando.value = false;
    }
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    cargarViajes();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Mis viajes</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Inicio">Inicio</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">
          {{ error }}
          <div class="mt-2">
            <v-btn size="small" variant="outlined" @click="cargarViajes">Reintentar</v-btn>
          </div>
        </v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="!viajes.length && !error" class="vacio">
          <p class="mb-3">Todavía no has hecho viajes.</p>
          <v-btn color="primary" to="/Buscar">Pedir viaje</v-btn>
        </div>

        <div v-for="viaje in viajes" :key="viaje.id" class="viaje tarjeta">
          <div class="fila">
            <span class="texto-secundario">{{ formatearFecha(viaje.created_at) }}</span>
            <span :class="['chip', claseEstado(viaje.estado)]">{{ textoEstado(viaje.estado) }}</span>
          </div>

          <div><span class="punto punto-origen"></span>{{ viaje.origen_texto }}</div>
          <div class="mb-2"><span class="punto punto-destino"></span>{{ viaje.destino_texto }}</div>

          <div class="fila">
            <span class="texto-secundario">
              {{ viaje.conductor ? 'Conductor: ' + viaje.conductor.nombre : 'Sin conductor asignado' }}
            </span>
            <span class="monto">{{ formatearMonto(viaje.precio) }}</span>
          </div>

          <div class="acciones">
            <v-btn
              v-if="ESTADOS_ACTIVOS.includes(viaje.estado)"
              size="small"
              variant="outlined"
              color="oscuro"
              :to="'/EsperaViaje?id=' + viaje.id"
            >
              Ver viaje
            </v-btn>

            <template v-if="viaje.estado === 'finalizado'">
              <v-btn
                size="small"
                variant="text"
                color="oscuro"
                :to="`/CalificarViaje?id=${viaje.id}&volver=/MisViajes`"
              >
                Calificar
              </v-btn>
              <v-btn size="small" variant="text" color="oscuro" :to="'/Reclamos?viaje=' + viaje.id">
                Reclamar
              </v-btn>
            </template>
          </div>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/misviajes.css"></style>
