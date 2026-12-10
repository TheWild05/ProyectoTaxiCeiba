<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearFecha, formatearMonto } from '../formato';

const router = useRouter();
const token = localStorage.getItem('token');

const resumen = ref(null);
const viajes = ref([]);
const pagina = ref(1);
const hayMas = ref(false);
const cargando = ref(true);
const cargandoMas = ref(false);
const error = ref(null);

const cargarGanancias = async (numeroPagina = 1) => {
    error.value = null;

    try {
        const respuesta = await api.get('/conductor/ganancias', {
            params: { page: numeroPagina },
            headers: { Authorization: `Bearer ${token}` },
        });

        const historial = respuesta.data.historial;

        resumen.value = respuesta.data.ganancias;
        viajes.value = numeroPagina === 1 ? historial.data : [...viajes.value, ...historial.data];
        pagina.value = historial.current_page;
        hayMas.value = historial.current_page < historial.last_page;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar tus ganancias.');
    } finally {
        cargando.value = false;
        cargandoMas.value = false;
    }
};

const cargarMas = () => {
    cargandoMas.value = true;
    cargarGanancias(pagina.value + 1);
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    cargarGanancias();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Ganancias</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/InicioConductor">Mi panel</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <template v-else-if="resumen">
          <div class="resumen">
            <div class="cuadro tarjeta">
              <div class="texto-secundario">Hoy</div>
              <div class="monto cifra">{{ formatearMonto(resumen.dia) }}</div>
            </div>
            <div class="cuadro tarjeta">
              <div class="texto-secundario">Esta semana</div>
              <div class="monto cifra">{{ formatearMonto(resumen.semana) }}</div>
            </div>
            <div class="cuadro tarjeta">
              <div class="texto-secundario">Total</div>
              <div class="monto cifra">{{ formatearMonto(resumen.totales) }}</div>
            </div>
          </div>

          <p class="texto-secundario mb-2">Solo se cuentan los viajes que ya fueron cobrados al pasajero.</p>

          <p class="titulo-seccion">Viajes cobrados</p>

          <p v-if="!viajes.length" class="texto-secundario">Todavía no tienes viajes cobrados.</p>

          <div v-for="(viaje, indice) in viajes" :key="indice" class="viaje tarjeta">
            <div class="fila">
              <span class="texto-secundario">{{ formatearFecha(viaje.fecha) }}</span>
              <span class="monto">{{ formatearMonto(viaje.ganancia) }}</span>
            </div>
            <div><span class="punto punto-origen"></span>{{ viaje.origen }}</div>
            <div><span class="punto punto-destino"></span>{{ viaje.destino }}</div>
          </div>

          <v-btn v-if="hayMas" block variant="text" color="oscuro" :loading="cargandoMas" @click="cargarMas">
            Cargar más
          </v-btn>

          <v-btn block variant="outlined" color="oscuro" class="mt-3" to="/Retiros">
            Retirar mis ganancias
          </v-btn>
        </template>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/ganancias.css"></style>
