<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../plugins/axios';
import BarraApp from '../components/BarraApp.vue';
import { mensajeError, sesionVencida } from '../errores';

const route = useRoute();
const router = useRouter();
const token = localStorage.getItem('token');

const NIVELES = ['', 'Muy malo', 'Malo', 'Regular', 'Bueno', 'Excelente'];

const puntuacion = ref(null);
const comentario = ref('');
const enviando = ref(false);
const error = ref(null);
const calificado = ref(false);
const yaCalificado = ref(false);

const idViaje = route.query.id;

// A dónde regresa al terminar. Solo se aceptan páginas de la aplicación
const volver = computed(() => {
    const ruta = route.query.volver;
    return typeof ruta === 'string' && /^\/[A-Za-z]+$/.test(ruta) ? ruta : '/Buscar';
});

const enviar = async () => {
    enviando.value = true;
    error.value = null;

    try {
        await api.post(`/viajes/${idViaje}/calificar`, {
            puntuacion: puntuacion.value,
            comentario: comentario.value.trim() || null,
        }, {
            headers: { Authorization: `Bearer ${token}` },
        });

        calificado.value = true;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        // 409: ese viaje ya tiene tu calificación
        if (e.response?.status === 409) {
            yaCalificado.value = true;
            return;
        }

        error.value = mensajeError(e, 'No fue posible guardar la calificación.');
    } finally {
        enviando.value = false;
    }
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    if (!idViaje) {
        error.value = 'No se indicó qué viaje quieres calificar.';
    }
});
</script>

<template>
  <v-app>
    <BarraApp titulo="Calificar viaje" />

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">
          {{ error }}
        </v-alert>

        <div v-if="yaCalificado">
          <p class="mb-3">Ya calificaste este viaje.</p>
          <v-btn block color="primary" :to="volver">Continuar</v-btn>
        </div>

        <div v-else-if="calificado">
          <div class="exito">Gracias. Tu calificación quedó registrada.</div>
          <v-btn block color="primary" :to="volver">Continuar</v-btn>
        </div>

        <v-form v-else-if="idViaje" @submit.prevent="enviar">
          <p class="mb-3">¿Cómo estuvo el viaje? Elige del 1 (muy malo) al 5 (excelente).</p>

          <v-btn-toggle
            v-model="puntuacion"
            mandatory
            divided
            variant="outlined"
            color="oscuro"
            class="puntos mb-2"
          >
            <v-btn v-for="numero in 5" :key="numero" :value="numero">{{ numero }}</v-btn>
          </v-btn-toggle>

          <p class="texto-secundario mb-4">{{ puntuacion ? NIVELES[puntuacion] : 'Sin calificar' }}</p>

          <v-textarea
            v-model="comentario"
            label="Comentario (opcional)"
            rows="3"
            counter="500"
            maxlength="500"
          />

          <v-btn
            type="submit"
            block
            color="primary"
            class="mt-2"
            :loading="enviando"
            :disabled="!puntuacion"
          >
            Enviar calificación
          </v-btn>
        </v-form>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/calificarviaje.css"></style>
