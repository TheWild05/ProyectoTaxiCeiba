<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';

const route = useRoute();
const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

const idViaje = route.query.id;

const enlace = ref('');
const cargando = ref(true);
const error = ref(null);
const copiado = ref(false);
const dialogoEmergencia = ref(false);
const enviandoAlerta = ref(false);
const alertaEnviada = ref(null);

const puedeCompartir = typeof navigator.share === 'function';

const enlaceWhatsapp = computed(() => {
    const texto = 'Sigue mi viaje en Transporte La Ceiba: ' + enlace.value;
    return 'https://wa.me/?text=' + encodeURIComponent(texto);
});

const generarEnlace = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const respuesta = await api.post(`/viajes/${idViaje}/compartir`, {}, encabezados);

        // El enlace abre la página de seguimiento, que no necesita iniciar sesión
        enlace.value = `${window.location.origin}/Seguimiento?token=${respuesta.data.token}`;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible crear el enlace para compartir.');
    } finally {
        cargando.value = false;
    }
};

const copiarEnlace = async () => {
    try {
        await navigator.clipboard.writeText(enlace.value);
        copiado.value = true;
    } catch {
        error.value = 'No se pudo copiar. Mantén presionado el enlace para copiarlo.';
    }
};

const compartir = async () => {
    try {
        await navigator.share({
            title: 'Mi viaje en Transporte La Ceiba',
            text: 'Sigue mi viaje en tiempo real:',
            url: enlace.value,
        });
    } catch {
        // El usuario cerró la ventana de compartir; no es un error
    }
};

const enviarEmergencia = async () => {
    enviandoAlerta.value = true;
    error.value = null;

    try {
        const respuesta = await api.post(`/viajes/${idViaje}/emergencia`, {}, encabezados);
        alertaEnviada.value = respuesta.data.message;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = e.response?.status === 404
            ? 'La alerta solo se puede enviar durante un viaje activo.'
            : mensajeError(e, 'No fue posible enviar la alerta. Llama al 911.');
    } finally {
        enviandoAlerta.value = false;
        dialogoEmergencia.value = false;
    }
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    if (!idViaje) {
        error.value = 'No se indicó qué viaje quieres compartir.';
        cargando.value = false;
        return;
    }

    generarEnlace();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Compartir viaje</v-app-bar-title>
      <template #append>
        <v-btn variant="text" :to="'/EsperaViaje?id=' + idViaje">Volver</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">
          {{ error }}
        </v-alert>

        <div v-if="alertaEnviada" class="exito">{{ alertaEnviada }}</div>

        <p class="titulo-seccion">Compartir con un contacto</p>
        <p class="texto-secundario mb-3">
          Quien abra el enlace verá dónde va el vehículo mientras dure el viaje.
        </p>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="enlace">
          <v-text-field
            :model-value="enlace"
            label="Enlace del viaje"
            readonly
            density="compact"
            :hint="copiado ? 'Enlace copiado' : ''"
            persistent-hint
          />

          <v-btn block color="primary" class="mt-2 mb-2" @click="copiarEnlace">
            Copiar enlace
          </v-btn>

          <v-btn block variant="outlined" color="oscuro" class="mb-2" :href="enlaceWhatsapp" target="_blank">
            Enviar por WhatsApp
          </v-btn>

          <v-btn v-if="puedeCompartir" block variant="text" color="oscuro" @click="compartir">
            Otras aplicaciones
          </v-btn>
        </div>

        <v-divider class="my-6" />

        <p class="titulo-seccion">Emergencia</p>
        <p class="texto-secundario mb-3">
          Avisa al equipo de Transporte La Ceiba que estás en peligro. Si es grave, llama también al 911.
        </p>

        <v-btn
          block
          size="large"
          color="error"
          :loading="enviandoAlerta"
          :disabled="!idViaje"
          @click="dialogoEmergencia = true"
        >
          Botón de emergencia
        </v-btn>
      </div>

      <v-dialog v-model="dialogoEmergencia" max-width="400">
        <v-card class="tarjeta">
          <v-card-title>¿Enviar alerta de emergencia?</v-card-title>
          <v-card-text>Los administradores recibirán la alerta con los datos de este viaje.</v-card-text>
          <v-card-actions>
            <v-spacer />
            <v-btn variant="text" color="oscuro" @click="dialogoEmergencia = false">No</v-btn>
            <v-btn color="error" :loading="enviandoAlerta" @click="enviarEmergencia">Sí, enviar alerta</v-btn>
          </v-card-actions>
        </v-card>
      </v-dialog>
    </v-main>
  </v-app>
</template>
