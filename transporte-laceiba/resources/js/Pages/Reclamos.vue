<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearFecha, formatearMonto } from '../formato';

const route = useRoute();
const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

// Los mismos tipos que acepta el backend (Reclamo::TIPOS)
const TIPOS = [
    { valor: 'cobro_incorrecto', texto: 'Cobro incorrecto' },
    { valor: 'conducta', texto: 'Conducta del conductor' },
    { valor: 'seguridad', texto: 'Seguridad' },
    { valor: 'otro', texto: 'Otro' },
];

const ESTADOS_RECLAMO = {
    abierto: { texto: 'Abierto', clase: 'chip-espera' },
    en_revision: { texto: 'En revisión', clase: 'chip-espera' },
    resuelto: { texto: 'Resuelto', clase: 'chip-activo' },
    rechazado: { texto: 'Rechazado', clase: 'chip-cancelado' },
};

const reclamos = ref([]);
const viajes = ref([]);
const cargando = ref(true);
const error = ref(null);
const exito = ref(null);

const viajeElegido = ref(route.query.viaje ? Number(route.query.viaje) : null);
const tipo = ref(null);
const descripcion = ref('');
const enviando = ref(false);

// Solo se pueden reclamar viajes terminados
const opcionesViaje = computed(() => {
    return viajes.value
        .filter((v) => v.estado === 'finalizado')
        .map((v) => ({
            valor: v.id,
            texto: `${formatearFecha(v.finalizado_en ?? v.created_at)} - ${v.destino_texto}`,
        }));
});

const textoTipo = (valor) => TIPOS.find((t) => t.valor === valor)?.texto ?? valor;

const cargarDatos = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const [respuestaReclamos, respuestaViajes] = await Promise.all([
            api.get('/reclamos', encabezados),
            api.get('/viajes', encabezados),
        ]);

        reclamos.value = respuestaReclamos.data;
        viajes.value = respuestaViajes.data;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cargar tus reclamos.');
    } finally {
        cargando.value = false;
    }
};

const enviarReclamo = async () => {
    enviando.value = true;
    error.value = null;
    exito.value = null;

    try {
        const respuesta = await api.post('/reclamos', {
            viaje_id: viajeElegido.value,
            tipo: tipo.value,
            descripcion: descripcion.value.trim(),
        }, encabezados);

        exito.value = respuesta.data.message;
        viajeElegido.value = null;
        tipo.value = null;
        descripcion.value = '';
        await cargarDatos();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible enviar el reclamo.');
    } finally {
        enviando.value = false;
    }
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
      <v-app-bar-title class="titulo-barra">Reclamos</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Inicio">Inicio</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>
        <div v-if="exito" class="exito">{{ exito }}</div>

        <p class="titulo-seccion">Nuevo reclamo</p>

        <v-form @submit.prevent="enviarReclamo">
          <v-select
            v-model="viajeElegido"
            :items="opcionesViaje"
            item-title="texto"
            item-value="valor"
            label="Viaje"
            menu-icon=""
            density="compact"
            :no-data-text="cargando ? 'Cargando...' : 'No tienes viajes finalizados'"
          />

          <v-select
            v-model="tipo"
            :items="TIPOS"
            item-title="texto"
            item-value="valor"
            label="Motivo"
            menu-icon=""
            density="compact"
          />

          <v-textarea
            v-model="descripcion"
            label="Cuéntanos qué pasó"
            rows="4"
            counter="1000"
            maxlength="1000"
          />

          <v-btn
            type="submit"
            block
            color="primary"
            :loading="enviando"
            :disabled="!viajeElegido || !tipo || !descripcion.trim()"
          >
            Enviar reclamo
          </v-btn>
        </v-form>

        <p class="titulo-seccion mt-6">Mis reclamos</p>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <p v-else-if="!reclamos.length" class="texto-secundario">No has hecho reclamos.</p>

        <div v-for="reclamo in reclamos" :key="reclamo.id" class="reclamo tarjeta">
          <div class="fila">
            <strong>{{ textoTipo(reclamo.tipo) }}</strong>
            <span :class="['chip', ESTADOS_RECLAMO[reclamo.estado]?.clase ?? 'chip-finalizado']">
              {{ ESTADOS_RECLAMO[reclamo.estado]?.texto ?? reclamo.estado }}
            </span>
          </div>
          <div class="texto-secundario mb-1">{{ formatearFecha(reclamo.created_at) }}</div>
          <div>{{ reclamo.descripcion }}</div>

          <div v-if="reclamo.respuesta" class="respuesta">
            <span class="texto-secundario">Respuesta:</span> {{ reclamo.respuesta }}
          </div>
          <div v-if="Number(reclamo.monto_reembolso) > 0" class="mt-1">
            Reembolso: <span class="monto">{{ formatearMonto(reclamo.monto_reembolso) }}</span>
          </div>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/reclamos.css"></style>
