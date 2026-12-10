<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError } from '../errores';
import { claseEstado, formatearFecha, textoEstado } from '../formato';
import { COLORES, crearMapa, crearMarca } from '../mapa';

// Página pública: la abre el contacto con el enlace, sin iniciar sesión
const route = useRoute();
const tokenSeguimiento = route.query.token;

let mapa = null;
let marcaConductor = null;
let temporizador = null;

const contenedor = ref(null);
const viaje = ref(null);
const cargando = ref(true);
const error = ref(null);

const cargarSeguimiento = async () => {
    try {
        const respuesta = await api.get('/seguimiento/' + tokenSeguimiento);
        viaje.value = respuesta.data;
        error.value = null;

        const ubicacion = viaje.value.ubicacion;

        if (ubicacion) {
            const punto = [ubicacion.latitud, ubicacion.longitud];

            if (marcaConductor) {
                marcaConductor.setLatLng(punto);
            } else {
                marcaConductor = crearMarca(mapa, punto[0], punto[1], COLORES.conductor, 9);
                mapa.setView(punto, 15);
            }
        }
    } catch (e) {
        // Cuando el viaje termina el enlace deja de funcionar
        if (e.response?.status === 404) {
            viaje.value = null;
            error.value = 'Este enlace ya no está disponible. El viaje terminó o el enlace no es válido.';
            clearInterval(temporizador);
        } else {
            error.value = mensajeError(e, 'No fue posible consultar el viaje.');
        }
    } finally {
        cargando.value = false;
    }
};

onMounted(() => {
    mapa = crearMapa(contenedor.value);

    if (!tokenSeguimiento) {
        error.value = 'El enlace está incompleto. Pide que te lo vuelvan a enviar.';
        cargando.value = false;
        return;
    }

    cargarSeguimiento();

    // Se actualiza cada 10 segundos
    temporizador = setInterval(cargarSeguimiento, 10000);
});

onBeforeUnmount(() => {
    clearInterval(temporizador);

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Seguimiento de viaje</v-app-bar-title>
    </v-app-bar>

    <v-main>
      <div ref="contenedor" class="mapa"></div>

      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">
          {{ error }}
        </v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="viaje">
          <div class="fila">
            <strong>Transporte La Ceiba</strong>
            <span :class="['chip', claseEstado(viaje.estado)]">{{ textoEstado(viaje.estado) }}</span>
          </div>

          <div class="mb-1"><span class="punto punto-origen"></span>{{ viaje.origen }}</div>
          <div class="mb-3"><span class="punto punto-destino"></span>{{ viaje.destino }}</div>

          <div v-if="viaje.conductor" class="tarjeta datos">
            <div><span class="texto-secundario">Conductor:</span> {{ viaje.conductor.nombre }}</div>
            <div v-if="viaje.vehiculo">
              <span class="texto-secundario">Vehículo:</span>
              {{ viaje.vehiculo.marca }} {{ viaje.vehiculo.modelo }}, {{ viaje.vehiculo.color }}.
              Placa {{ viaje.vehiculo.placa }}
            </div>
          </div>

          <p class="texto-secundario mt-3">
            <template v-if="viaje.ubicacion">
              Ubicación actualizada: {{ formatearFecha(viaje.ubicacion.actualizada_en) }}
            </template>
            <template v-else>Todavía no hay ubicación del vehículo.</template>
          </p>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/seguimiento.css"></style>
