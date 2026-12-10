<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mostrarAviso, pedirPermisoAvisos, permisoAvisos } from '../avisos';
import IconoCarro from './IconoCarro.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const router = useRouter();
const token = localStorage.getItem('token');
const encabezados = { headers: { Authorization: `Bearer ${token}` } };

const usuario = ref(null);
const sinLeer = ref(0);
const permiso = ref(permisoAvisos());

// Avisos que ya se vieron, para no repetir la ventanita del navegador
const vistos = new Set();
let primeraVez = true;
let temporizador = null;

const opcionesPasajero = [
    { texto: 'Pedir viaje', ruta: '/Buscar' },
    { texto: 'Mis viajes', ruta: '/MisViajes' },
    { texto: 'Pagos', ruta: '/Tarjetas' },
    { texto: 'Avisos', ruta: '/Notificaciones', avisos: true },
    { texto: 'Reclamos', ruta: '/Reclamos' },
];

const opcionesConductor = [
    { texto: 'Mi panel', ruta: '/InicioConductor' },
    { texto: 'Solicitudes', ruta: '/Solicitudes' },
    { texto: 'Ganancias', ruta: '/Ganancias' },
    { texto: 'Retiros', ruta: '/Retiros' },
];

const opciones = computed(() => {
    return usuario.value?.rol === 'conductor' ? opcionesConductor : opcionesPasajero;
});

const cargar = async () => {
    try {
        const perfil = await api.get('/profile', encabezados);
        usuario.value = perfil.data.usuario;
    } catch {
        return;
    }

    if (usuario.value.rol !== 'pasajero') return;

    revisarAvisos();
};

// Consulta los avisos del pasajero y muestra en el navegador los que acaban de llegar
const revisarAvisos = async () => {
    try {
        const respuesta = await api.get('/notificaciones', encabezados);
        const sinLeerAhora = respuesta.data.notificaciones.data.filter((n) => !n.read_at);

        sinLeer.value = respuesta.data.sin_leer;

        sinLeerAhora.forEach((n) => {
            if (!primeraVez && !vistos.has(n.id)) mostrarAviso(n.data.mensaje);
            vistos.add(n.id);
        });

        primeraVez = false;
    } catch {
        sinLeer.value = 0;
    }
};

const activarAvisos = async () => {
    permiso.value = await pedirPermisoAvisos();
};

const cerrar = () => emit('update:modelValue', false);

const salir = async () => {
    try {
        await api.post('/logout', {}, encabezados);
    } catch {
        // Aunque falle, se borra la sesión del navegador
    }

    localStorage.removeItem('token');
    localStorage.removeItem('disponible');
    router.push('/Login');
};

// Cada vez que se abre se vuelve a consultar para que el contador esté al día
watch(() => props.modelValue, (abierto) => {
    if (abierto) cargar();
});

onMounted(async () => {
    await cargar();

    // Cada 10 segundos se revisa si hay avisos nuevos
    if (usuario.value?.rol === 'pasajero') {
        temporizador = setInterval(revisarAvisos, 10000);
    }
});

onBeforeUnmount(() => clearInterval(temporizador));
</script>

<template>
  <v-navigation-drawer
    :model-value="modelValue"
    temporary
    location="right"
    width="280"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div class="cabecera">
      <span class="marca"><IconoCarro />CEIBAGO!</span>

      <div v-if="usuario" class="datos">
        <p class="nombre">{{ usuario.nombre }}</p>
        <p class="correo">{{ usuario.email ?? usuario.telefono }}</p>
      </div>
    </div>

    <v-list nav>
      <v-list-item
        v-for="opcion in opciones"
        :key="opcion.ruta"
        :to="opcion.ruta"
        color="oscuro"
        @click="cerrar"
      >
        <v-list-item-title>
          {{ opcion.texto }}
          <span v-if="opcion.avisos && sinLeer > 0" class="contador">{{ sinLeer }}</span>
        </v-list-item-title>
      </v-list-item>
    </v-list>

    <template #append>
      <div class="pie">
        <v-btn
          v-if="usuario?.rol === 'pasajero' && permiso === 'default'"
          variant="text"
          color="oscuro"
          block
          class="mb-2"
          @click="activarAvisos"
        >
          Activar avisos del navegador
        </v-btn>
        <v-btn block variant="outlined" color="oscuro" @click="salir">Salir</v-btn>
      </div>
    </template>
  </v-navigation-drawer>
</template>

<style scoped src="../../css/menulateral.css"></style>
