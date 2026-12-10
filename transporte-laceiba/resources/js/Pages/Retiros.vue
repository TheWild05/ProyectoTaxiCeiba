<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError, sesionVencida } from '../errores';
import { formatearFecha, formatearMonto } from '../formato';

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

const ESTADOS_RETIRO = {
    pendiente: { texto: 'Pendiente', clase: 'chip-espera' },
    aprobado: { texto: 'Aprobado', clase: 'chip-activo' },
    pagado: { texto: 'Pagado', clase: 'chip-activo' },
    rechazado: { texto: 'Rechazado', clase: 'chip-cancelado' },
};

const saldo = ref(null);
const retiros = ref([]);
const cargando = ref(true);
const error = ref(null);
const exito = ref(null);

const monto = ref('');
const pidiendo = ref(false);

const editandoCuenta = ref(false);
const banco = ref('');
const numeroCuenta = ref('');
const titular = ref('');
const guardandoCuenta = ref(false);

const tieneCuenta = computed(() => !!saldo.value?.cuenta.banco);

const montoValido = computed(() => {
    const valor = Number(monto.value);
    return valor > 0 && valor <= saldo.value.disponible;
});

const avisarError = (e, porDefecto) => {
    if (sesionVencida(e, router)) return;
    exito.value = null;
    error.value = mensajeError(e, porDefecto);
};

const cargarDatos = async () => {
    try {
        const [respuestaSaldo, respuestaRetiros] = await Promise.all([
            api.get('/saldo', encabezados),
            api.get('/retiros', encabezados),
        ]);

        saldo.value = respuestaSaldo.data;
        retiros.value = respuestaRetiros.data;
    } catch (e) {
        avisarError(e, 'No fue posible cargar tu saldo.');
    } finally {
        cargando.value = false;
    }
};

const abrirCuenta = () => {
    banco.value = saldo.value.cuenta.banco ?? '';
    titular.value = saldo.value.cuenta.titular ?? '';
    // El número completo nunca se muestra; se escribe de nuevo
    numeroCuenta.value = '';
    editandoCuenta.value = true;
};

const guardarCuenta = async () => {
    guardandoCuenta.value = true;
    error.value = null;
    exito.value = null;

    try {
        const respuesta = await api.put('/cuenta-bancaria', {
            banco: banco.value.trim(),
            numero_cuenta: numeroCuenta.value.trim(),
            titular_cuenta: titular.value.trim(),
        }, encabezados);

        exito.value = respuesta.data.message;
        numeroCuenta.value = '';
        editandoCuenta.value = false;
        await cargarDatos();
    } catch (e) {
        avisarError(e, 'No fue posible guardar la cuenta.');
    } finally {
        guardandoCuenta.value = false;
    }
};

const pedirRetiro = async () => {
    pidiendo.value = true;
    error.value = null;
    exito.value = null;

    try {
        const respuesta = await api.post('/retiros', { monto: Number(monto.value) }, encabezados);

        exito.value = respuesta.data.message;
        monto.value = '';
        await cargarDatos();
    } catch (e) {
        avisarError(e, 'No fue posible pedir el retiro.');
    } finally {
        pidiendo.value = false;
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
      <v-app-bar-title class="titulo-barra">Retiros</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/InicioConductor">Mi panel</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <v-alert v-if="error" color="error" class="mb-3">{{ error }}</v-alert>
        <div v-if="exito" class="exito">{{ exito }}</div>

        <v-progress-linear v-if="cargando" indeterminate color="oscuro" />

        <template v-else-if="saldo">
          <div class="disponible tarjeta">
            <div class="texto-secundario">Saldo disponible</div>
            <div class="monto cifra">{{ formatearMonto(saldo.disponible) }}</div>
            <div class="texto-secundario">
              Ganado {{ formatearMonto(saldo.ganado) }}.
              Retirado {{ formatearMonto(saldo.retirado - saldo.pendiente_de_aprobar) }}.
              <!-- Lo retirado ya incluye lo que está en revisión -->
              <template v-if="saldo.pendiente_de_aprobar > 0">
                En revisión {{ formatearMonto(saldo.pendiente_de_aprobar) }}.
              </template>
            </div>
          </div>

          <p class="titulo-seccion">Cuenta bancaria</p>

          <div v-if="!editandoCuenta" class="fila">
            <span v-if="tieneCuenta">
              {{ saldo.cuenta.banco }}, cuenta terminada en {{ saldo.cuenta.ultimos_digitos }}
              <span class="texto-secundario">a nombre de {{ saldo.cuenta.titular }}</span>
            </span>
            <span v-else class="texto-secundario">Todavía no registras una cuenta.</span>
            <v-btn size="small" variant="text" color="oscuro" @click="abrirCuenta">
              {{ tieneCuenta ? 'Cambiar' : 'Agregar' }}
            </v-btn>
          </div>

          <v-form v-else @submit.prevent="guardarCuenta">
            <v-text-field v-model="banco" label="Banco" density="compact" />
            <v-text-field
              v-model="numeroCuenta"
              label="Número de cuenta"
              inputmode="numeric"
              maxlength="20"
              hint="Solo números, de 6 a 20 dígitos"
              density="compact"
            />
            <v-text-field v-model="titular" label="Titular de la cuenta" density="compact" />

            <div class="botones">
              <v-btn variant="text" color="oscuro" @click="editandoCuenta = false">Cancelar</v-btn>
              <v-btn
                type="submit"
                variant="outlined"
                color="oscuro"
                :loading="guardandoCuenta"
                :disabled="!banco.trim() || !numeroCuenta.trim() || !titular.trim()"
              >
                Guardar cuenta
              </v-btn>
            </div>
          </v-form>

          <p class="titulo-seccion">Pedir retiro</p>

          <v-form @submit.prevent="pedirRetiro">
            <v-text-field
              v-model="monto"
              label="Monto en lempiras"
              type="number"
              min="1"
              :max="saldo.disponible"
              :hint="'Máximo ' + formatearMonto(saldo.disponible)"
              persistent-hint
              density="compact"
            />

            <v-btn
              type="submit"
              block
              color="primary"
              class="mt-3"
              :loading="pidiendo"
              :disabled="!montoValido || !tieneCuenta"
            >
              Solicitar retiro
            </v-btn>

            <p v-if="!tieneCuenta" class="texto-secundario mt-2">Agrega tu cuenta bancaria para poder retirar.</p>
          </v-form>

          <p class="titulo-seccion mt-6">Historial</p>

          <p v-if="!retiros.length" class="texto-secundario">Todavía no has pedido retiros.</p>

          <div v-for="retiro in retiros" :key="retiro.id" class="retiro tarjeta">
            <div class="fila">
              <span class="texto-secundario">{{ formatearFecha(retiro.created_at) }}</span>
              <span :class="['chip', ESTADOS_RETIRO[retiro.estado]?.clase ?? 'chip-finalizado']">
                {{ ESTADOS_RETIRO[retiro.estado]?.texto ?? retiro.estado }}
              </span>
            </div>
            <div class="monto">{{ formatearMonto(retiro.monto) }}</div>
          </div>
        </template>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/retiros.css"></style>
