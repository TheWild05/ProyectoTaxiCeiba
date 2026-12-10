<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { claseEstado, formatearMonto, textoEstado } from '../formato';
import { COLORES, crearMapa, crearMarca, dibujarRuta, encuadrar, pedirRuta } from '../mapa';
import { detenerUbicacion, empezarUbicacion } from '../ubicacion';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

// Pasos del viaje en orden: aceptado, en camino, en curso, finalizado
const BOTONES = {
    ir: 'Ir a recoger al pasajero',
    llegar: 'Llegué al punto de recogida',
    iniciar: 'Iniciar viaje',
    finalizar: 'Finalizar viaje',
};

const INSTRUCCIONES = {
    ir: 'Confirma que vas en camino para avisarle al pasajero.',
    llegar: 'Sigue la ruta punteada hasta el punto de recogida.',
    iniciar: 'Cuando el pasajero suba al vehículo, inicia el viaje.',
    finalizar: 'Lleva al pasajero hasta su destino.',
};

const DIALOGOS = {
    finalizar: { titulo: '¿Finalizar el viaje?', texto: 'Se le cobrará al pasajero el monto del viaje.', boton: 'Sí, finalizar' },
    cancelar: { titulo: '¿Cancelar el viaje?', texto: 'El pasajero será avisado y tendrá que pedir otro viaje.', boton: 'Sí, cancelar' },
    emergencia: { titulo: '¿Enviar alerta de emergencia?', texto: 'Los administradores recibirán la alerta con los datos de este viaje.', boton: 'Sí, enviar alerta' },
};

let mapa = null;
let marcaConductor = null;
let capaRecogida = null;
let consulta = null;
let rutaDibujada = false;
let ultimaRecogida = 0;

const contenedor = ref(null);
const viaje = ref(null);
const cargando = ref(true);
const procesando = ref(false);
const error = ref(null);
const aviso = ref(null);
const dialogo = ref(null);
const terminado = ref(null);
const cancelado = ref(false);
const viajePerdido = ref(false);
const alertaEnviada = ref(null);

const paso = computed(() => {
    const v = viaje.value;

    if (!v) return null;
    if (v.estado === 'aceptado') return 'ir';
    if (v.estado === 'en_camino' && !v.llegada_en) return 'llegar';
    if (v.estado === 'en_camino') return 'iniciar';
    return 'finalizar';
});

const puedeCancelar = computed(() => ['aceptado', 'en_camino'].includes(viaje.value?.estado));

const textoEstadoViaje = computed(() => {
    if (paso.value === 'iniciar') return 'En el punto de recogida';
    return textoEstado(viaje.value.estado);
});

// Abre la navegación de Google Maps hacia el pasajero o hacia el destino
const enlaceNavegacion = computed(() => {
    const v = viaje.value;
    const haciaDestino = v.estado === 'en_curso';
    const lat = haciaDestino ? v.destino_latitud : v.origen_latitud;
    const lng = haciaDestino ? v.destino_longitud : v.origen_longitud;

    return `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
});

const quitarRecogida = () => {
    if (capaRecogida) {
        mapa.removeLayer(capaRecogida);
        capaRecogida = null;
    }
};

// Ruta punteada desde el conductor hasta el pasajero. Se actualiza cada minuto
const dibujarRecogida = async () => {
    if (!viaje.value || !marcaConductor || !['ir', 'llegar'].includes(paso.value)) {
        quitarRecogida();
        return;
    }

    if (Date.now() - ultimaRecogida < 60000) return;
    ultimaRecogida = Date.now();

    const desde = marcaConductor.getLatLng();
    const conductor = { lat: desde.lat, lng: desde.lng };
    const origen = { lat: viaje.value.origen_latitud, lng: viaje.value.origen_longitud };
    const camino = await pedirRuta(conductor, origen);

    quitarRecogida();
    capaRecogida = dibujarRuta(mapa, conductor, origen, camino, true);
};

const dibujarViaje = async () => {
    if (rutaDibujada) return;
    rutaDibujada = true;

    const origen = { lat: viaje.value.origen_latitud, lng: viaje.value.origen_longitud };
    const destino = { lat: viaje.value.destino_latitud, lng: viaje.value.destino_longitud };

    crearMarca(mapa, origen.lat, origen.lng, COLORES.origen);
    crearMarca(mapa, destino.lat, destino.lng, COLORES.destino);

    const camino = await pedirRuta(origen, destino);
    dibujarRuta(mapa, origen, destino, camino);

    const puntos = [[origen.lat, origen.lng], [destino.lat, destino.lng]];
    if (marcaConductor) puntos.push(marcaConductor.getLatLng());
    encuadrar(mapa, puntos);
};

const mostrarConductor = (punto) => {
    aviso.value = null;

    if (marcaConductor) {
        marcaConductor.setLatLng([punto.lat, punto.lng]);
    } else {
        marcaConductor = crearMarca(mapa, punto.lat, punto.lng, COLORES.conductor, 9);
    }

    dibujarRecogida();
};

const alFallarUbicacion = (mensaje, e) => {
    if (e && sesionVencida(e, router)) return;
    aviso.value = mensaje;
};

const terminarSeguimiento = () => {
    clearInterval(consulta);
    detenerUbicacion();
    quitarRecogida();
};

const cargarViaje = async () => {
    try {
        const respuesta = await api.get('/conductor/viaje-actual', encabezados);

        // Si el viaje desaparece sin que el conductor lo terminara, lo canceló el pasajero
        if (!respuesta.data.viaje) {
            if (viaje.value) viajePerdido.value = true;
            viaje.value = null;
            terminarSeguimiento();
            return;
        }

        viaje.value = respuesta.data.viaje;
        error.value = null;
        dibujarViaje();
        dibujarRecogida();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible consultar tu viaje.');
    } finally {
        cargando.value = false;
    }
};

const avanzar = () => {
    if (paso.value === 'finalizar') {
        dialogo.value = 'finalizar';
        return;
    }

    cambiarEstado();
};

const cambiarEstado = async () => {
    const id = viaje.value.id;

    procesando.value = true;
    error.value = null;

    try {
        if (paso.value === 'llegar') {
            await api.patch(`/viajes/${id}/llegada`, {}, encabezados);
        } else {
            const estado = { ir: 'en_camino', iniciar: 'en_curso', finalizar: 'finalizado' }[paso.value];
            const respuesta = await api.patch(`/viajes/${id}/estado`, { estado }, encabezados);

            if (estado === 'finalizado') {
                terminado.value = {
                    id,
                    ganancia: viaje.value.ganancia_conductor,
                    mensajePago: respuesta.data.mensaje_pago,
                };
                viaje.value = null;
                terminarSeguimiento();
                return;
            }
        }

        ultimaRecogida = 0;
        await cargarViaje();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible actualizar el viaje.');
        await cargarViaje();
    } finally {
        procesando.value = false;
        dialogo.value = null;
    }
};

const cancelarViaje = async () => {
    procesando.value = true;
    error.value = null;

    try {
        await api.patch(`/viajes/${viaje.value.id}/cancelar-conductor`, {}, encabezados);
        cancelado.value = true;
        viaje.value = null;
        terminarSeguimiento();
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible cancelar el viaje.');
    } finally {
        procesando.value = false;
        dialogo.value = null;
    }
};

const enviarEmergencia = async () => {
    procesando.value = true;
    error.value = null;

    try {
        const respuesta = await api.post(`/viajes/${viaje.value.id}/emergencia`, {}, encabezados);
        alertaEnviada.value = respuesta.data.message;
    } catch (e) {
        if (sesionVencida(e, router)) return;

        error.value = mensajeError(e, 'No fue posible enviar la alerta. Llama al 911.');
    } finally {
        procesando.value = false;
        dialogo.value = null;
    }
};

const confirmarDialogo = () => {
    if (dialogo.value === 'finalizar') cambiarEstado();
    if (dialogo.value === 'cancelar') cancelarViaje();
    if (dialogo.value === 'emergencia') enviarEmergencia();
};

onMounted(async () => {
    if (!token) {
        router.push('/Login');
        return;
    }

    mapa = crearMapa(contenedor.value);

    await cargarViaje();

    if (viaje.value) {
        empezarUbicacion(mostrarConductor, alFallarUbicacion);

        // Se revisa cada 10 segundos por si el pasajero cancela
        consulta = setInterval(cargarViaje, 10000);
    }
});

onBeforeUnmount(() => {
    terminarSeguimiento();

    if (mapa) mapa.remove();
});
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Viaje</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/InicioConductor">Mi panel</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div ref="contenedor" class="mapa"></div>

      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>
        <v-alert v-if="aviso" color="warning" class="mb-3">{{ aviso }}</v-alert>
        <div v-if="alertaEnviada" class="exito">{{ alertaEnviada }}</div>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <div v-else-if="terminado">
          <div class="exito">Viaje finalizado. Ganaste {{ formatearMonto(terminado.ganancia) }}.</div>
          <p v-if="terminado.mensajePago" class="texto-secundario mb-3">Pago: {{ terminado.mensajePago }}</p>
          <v-btn block color="primary" class="mb-2" :to="`/CalificarViaje?id=${terminado.id}&volver=/InicioConductor`">
            Calificar al pasajero
          </v-btn>
          <v-btn block variant="text" color="oscuro" to="/InicioConductor">Volver al panel</v-btn>
        </div>

        <div v-else-if="cancelado || viajePerdido || !viaje">
          <p class="mb-3">
            <template v-if="cancelado">Cancelaste el viaje.</template>
            <template v-else-if="viajePerdido">El viaje ya no está activo. Es posible que el pasajero lo haya cancelado.</template>
            <template v-else>No tienes un viaje activo.</template>
          </p>
          <v-btn block color="primary" to="/Solicitudes">Ver solicitudes</v-btn>
        </div>

        <div v-else>
          <div class="fila">
            <span :class="['chip', claseEstado(viaje.estado)]">{{ textoEstadoViaje }}</span>
            <span>Ganas <span class="monto">{{ formatearMonto(viaje.ganancia_conductor) }}</span></span>
          </div>

          <p class="mb-2"><span class="texto-secundario">Pasajero:</span> {{ viaje.pasajero }}</p>

          <div><span class="punto punto-origen"></span>{{ viaje.origen_texto }}</div>
          <div class="mb-3"><span class="punto punto-destino"></span>{{ viaje.destino_texto }}</div>

          <p class="texto-secundario mb-2">{{ INSTRUCCIONES[paso] }}</p>

          <v-btn block size="large" color="primary" class="mb-2" :loading="procesando" @click="avanzar">
            {{ BOTONES[paso] }}
          </v-btn>

          <v-btn block variant="text" color="oscuro" class="mb-2" :href="enlaceNavegacion" target="_blank">
            Navegar con Google Maps
          </v-btn>

          <div class="acciones">
            <v-btn v-if="puedeCancelar" variant="outlined" color="error" @click="dialogo = 'cancelar'">
              Cancelar viaje
            </v-btn>
            <v-btn variant="text" color="error" @click="dialogo = 'emergencia'">
              Emergencia
            </v-btn>
          </div>
        </div>
      </div>

      <v-dialog :model-value="!!dialogo" max-width="400" @update:model-value="dialogo = null">
        <v-card v-if="dialogo" class="tarjeta">
          <v-card-title>{{ DIALOGOS[dialogo].titulo }}</v-card-title>
          <v-card-text>{{ DIALOGOS[dialogo].texto }}</v-card-text>
          <v-card-actions>
            <v-spacer />
            <v-btn variant="text" color="oscuro" @click="dialogo = null">No</v-btn>
            <v-btn
              :color="dialogo === 'finalizar' ? 'primary' : 'error'"
              :loading="procesando"
              @click="confirmarDialogo"
            >
              {{ DIALOGOS[dialogo].boton }}
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-dialog>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/viajeconductor.css"></style>
