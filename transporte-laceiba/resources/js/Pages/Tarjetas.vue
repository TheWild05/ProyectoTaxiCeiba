<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearFecha, formatearMonto } from '../formato';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

const ESTADOS_PAGO = {
    aprobado: { texto: 'Pagado', clase: 'chip-activo' },
    pendiente: { texto: 'Pendiente', clase: 'chip-espera' },
    fallido: { texto: 'Rechazado', clase: 'chip-cancelado' },
    reembolsado: { texto: 'Reembolsado', clase: 'chip-finalizado' },
};

const pestana = ref('tarjetas');
const tarjetas = ref([]);
const pagos = ref([]);
const viajes = ref([]);
const cargando = ref(true);
const error = ref(null);
const exito = ref(null);

// Datos del formulario. No se guardan en ningún lado después de enviarlos
const numero = ref('');
const mes = ref('');
const anio = ref('');
const cvv = ref('');
const predeterminada = ref(false);
const guardando = ref(false);

const tarjetaPorEliminar = ref(null);
const eliminando = ref(false);
const pagando = ref(null);

// Viajes terminados que todavía no tienen un pago aprobado
const pendientesDePago = computed(() => {
    const pagados = pagos.value
        .filter((p) => ['aprobado', 'reembolsado'].includes(p.estado))
        .map((p) => p.viaje_id);

    return viajes.value.filter((v) => v.estado === 'finalizado' && !pagados.includes(v.id));
});

const recibos = computed(() => {
    return [...pagos.value].sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
});

const nombreMarca = (marca) => (marca ? marca.charAt(0).toUpperCase() + marca.slice(1) : 'Tarjeta');

const avisarError = (e, porDefecto) => {
    if (sesionVencida(e, router)) return;
    exito.value = null;
    error.value = mensajeError(e, porDefecto);
};

const cargarDatos = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const [respuestaTarjetas, respuestaPagos, respuestaViajes] = await Promise.all([
            api.get('/tarjetas', encabezados),
            api.get('/pagos', encabezados),
            api.get('/viajes', encabezados),
        ]);

        tarjetas.value = respuestaTarjetas.data;
        pagos.value = respuestaPagos.data;
        viajes.value = respuestaViajes.data;
    } catch (e) {
        avisarError(e, 'No fue posible cargar tus tarjetas y recibos.');
    } finally {
        cargando.value = false;
    }
};

const guardarTarjeta = async () => {
    guardando.value = true;
    error.value = null;
    exito.value = null;

    try {
        const respuesta = await api.post('/tarjetas', {
            numero: numero.value.replace(/\s/g, ''),
            mes: Number(mes.value),
            anio: Number(anio.value),
            cvv: cvv.value,
            predeterminada: predeterminada.value,
        }, encabezados);

        exito.value = respuesta.data.message;
        numero.value = '';
        mes.value = '';
        anio.value = '';
        cvv.value = '';
        predeterminada.value = false;
        await cargarDatos();
    } catch (e) {
        avisarError(e, 'No fue posible guardar la tarjeta.');
    } finally {
        guardando.value = false;
    }
};

const hacerPredeterminada = async (tarjeta) => {
    try {
        const respuesta = await api.patch(`/tarjetas/${tarjeta.id}/predeterminada`, {}, encabezados);
        exito.value = respuesta.data.message;
        error.value = null;
        await cargarDatos();
    } catch (e) {
        avisarError(e, 'No fue posible cambiar la tarjeta predeterminada.');
    }
};

const eliminarTarjeta = async () => {
    eliminando.value = true;

    try {
        const respuesta = await api.delete(`/tarjetas/${tarjetaPorEliminar.value.id}`, encabezados);
        exito.value = respuesta.data.message;
        error.value = null;
        await cargarDatos();
    } catch (e) {
        avisarError(e, 'No fue posible eliminar la tarjeta.');
    } finally {
        eliminando.value = false;
        tarjetaPorEliminar.value = null;
    }
};

// Cobra el viaje con la tarjeta predeterminada
const pagarViaje = async (idViaje) => {
    pagando.value = idViaje;
    error.value = null;
    exito.value = null;

    try {
        const respuesta = await api.post('/pagos', { viaje_id: idViaje }, encabezados);
        exito.value = respuesta.data.message;
    } catch (e) {
        avisarError(e, 'No fue posible pagar el viaje.');
    } finally {
        pagando.value = null;
        await cargarDatos();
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
      <v-app-bar-title class="titulo-barra">Pagos</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Inicio">Inicio</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <v-tabs v-model="pestana" grow color="oscuro">
        <v-tab value="tarjetas">Tarjetas</v-tab>
        <v-tab value="recibos">Recibos</v-tab>
      </v-tabs>

      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>
        <div v-if="exito" class="exito">{{ exito }}</div>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" class="mb-3" />

        <div v-if="pestana === 'tarjetas'">
          <p v-if="!cargando && !tarjetas.length" class="texto-secundario mb-3">
            No tienes tarjetas guardadas. Agrega una para pagar tus viajes.
          </p>

          <div v-for="tarjeta in tarjetas" :key="tarjeta.id" class="elemento tarjeta">
            <div class="fila">
              <span><strong>{{ nombreMarca(tarjeta.marca) }}</strong> terminada en {{ tarjeta.ultimos_cuatro }}</span>
              <span v-if="tarjeta.predeterminada" class="chip chip-activo">Predeterminada</span>
            </div>
            <div class="acciones">
              <v-btn
                v-if="!tarjeta.predeterminada"
                size="small"
                variant="text"
                color="oscuro"
                @click="hacerPredeterminada(tarjeta)"
              >
                Usar por defecto
              </v-btn>
              <v-btn size="small" variant="text" color="oscuro" @click="tarjetaPorEliminar = tarjeta">
                Eliminar
              </v-btn>
            </div>
          </div>

          <p class="titulo-seccion">Agregar tarjeta</p>

          <v-form @submit.prevent="guardarTarjeta">
            <v-text-field
              v-model="numero"
              label="Número de tarjeta"
              inputmode="numeric"
              autocomplete="cc-number"
              maxlength="19"
              density="compact"
            />

            <div class="columnas">
              <v-text-field v-model="mes" label="Mes (MM)" inputmode="numeric" maxlength="2" density="compact" />
              <v-text-field v-model="anio" label="Año (AAAA)" inputmode="numeric" maxlength="4" density="compact" />
              <v-text-field
                v-model="cvv"
                label="CVV"
                type="password"
                inputmode="numeric"
                maxlength="3"
                autocomplete="cc-csc"
                density="compact"
              />
            </div>

            <v-switch v-model="predeterminada" label="Usar como tarjeta predeterminada" color="oscuro" hide-details />

            <p class="texto-secundario mb-3">Solo guardamos la marca y los últimos 4 dígitos.</p>

            <v-btn
              type="submit"
              block
              color="primary"
              :loading="guardando"
              :disabled="!numero || !mes || !anio || cvv.length !== 3"
            >
              Guardar tarjeta
            </v-btn>
          </v-form>
        </div>

        <div v-else>
          <div v-if="pendientesDePago.length">
            <p class="titulo-seccion">Pendientes de pago</p>

            <div v-for="viaje in pendientesDePago" :key="viaje.id" class="elemento tarjeta">
              <div class="texto-secundario">{{ formatearFecha(viaje.finalizado_en) }}</div>
              <div>{{ viaje.origen_texto }} a {{ viaje.destino_texto }}</div>
              <div class="fila mt-2">
                <span class="monto">{{ formatearMonto(viaje.precio) }}</span>
                <v-btn
                  size="small"
                  variant="outlined"
                  color="oscuro"
                  :loading="pagando === viaje.id"
                  @click="pagarViaje(viaje.id)"
                >
                  Pagar
                </v-btn>
              </div>
            </div>
          </div>

          <p class="titulo-seccion">Recibos</p>

          <p v-if="!cargando && !recibos.length" class="texto-secundario">Todavía no tienes pagos.</p>

          <div v-for="pago in recibos" :key="pago.id" class="elemento tarjeta">
            <div class="fila">
              <span class="texto-secundario">{{ formatearFecha(pago.pagado_en ?? pago.created_at) }}</span>
              <span :class="['chip', ESTADOS_PAGO[pago.estado]?.clase ?? 'chip-finalizado']">
                {{ ESTADOS_PAGO[pago.estado]?.texto ?? pago.estado }}
              </span>
            </div>
            <div v-if="pago.viaje">{{ pago.viaje.origen_texto }} a {{ pago.viaje.destino_texto }}</div>
            <div class="fila mt-2">
              <span class="texto-secundario">{{ pago.referencia_transaccion ? 'Ref. ' + pago.referencia_transaccion : 'Sin referencia' }}</span>
              <span class="monto">{{ formatearMonto(pago.monto) }}</span>
            </div>
          </div>
        </div>
      </div>

      <v-dialog :model-value="!!tarjetaPorEliminar" max-width="400" @update:model-value="tarjetaPorEliminar = null">
        <v-card v-if="tarjetaPorEliminar" class="tarjeta">
          <v-card-title>¿Eliminar la tarjeta?</v-card-title>
          <v-card-text>
            {{ nombreMarca(tarjetaPorEliminar.marca) }} terminada en {{ tarjetaPorEliminar.ultimos_cuatro }}
          </v-card-text>
          <v-card-actions>
            <v-spacer />
            <v-btn variant="text" color="oscuro" @click="tarjetaPorEliminar = null">No</v-btn>
            <v-btn color="error" :loading="eliminando" @click="eliminarTarjeta">Sí, eliminar</v-btn>
          </v-card-actions>
        </v-card>
      </v-dialog>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/tarjetas.css"></style>
