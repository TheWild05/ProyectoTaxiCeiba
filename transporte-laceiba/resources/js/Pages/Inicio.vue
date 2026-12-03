<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';

const router = useRouter();

const usuario = ref(null);
const error = ref(null);

const token = localStorage.getItem('token');

const obtenerPerfil = async () => {
    error.value = null;

    try {
        const respuesta = await api.get('/profile', {
            headers: { Authorization: `Bearer ${token}` },
        });
        usuario.value = respuesta.data.usuario;
    } catch (e) {
        error.value = 'No fue posible cargar el perfil.';
        console.error(e);
    }
};

const cerrarSesion = async () => {
    try {
        await api.post('/logout', {}, {
            headers: { Authorization: `Bearer ${token}` },
        });
    } catch (e) {
        console.error(e);
    }

    localStorage.removeItem('token');
    router.push('/Login');
};

onMounted(() => {
    if (!token) {
        router.push('/Login');
        return;
    }

    obtenerPerfil();
});
</script>

<template>
  <v-app>
    <v-main>
      <v-container>
        <v-card max-width="500" class="mx-auto mt-10">
          <v-card-title>
            Bienvenido
          </v-card-title>

          <v-card-text>
            <v-alert
              v-if="error"
              color="error"
              class="mb-4"
            >
              {{ error }}
            </v-alert>

            <div v-if="usuario">
              <p><strong>Nombre:</strong> {{ usuario.nombre }}</p>
              <p><strong>Correo:</strong> {{ usuario.email }}</p>
              <p><strong>Teléfono:</strong> {{ usuario.telefono }}</p>
              <p><strong>Rol:</strong> {{ usuario.rol }}</p>
            </div>
          </v-card-text>

          <v-card-actions>
            <v-btn
              v-if="usuario?.rol === 'pasajero'"
              color="primary"
              to="/Buscar"
            >
              Pedir viaje
            </v-btn>

            <v-btn
              v-if="usuario?.rol === 'conductor'"
              color="primary"
              to="/Solicitudes"
            >
              Ver solicitudes
            </v-btn>

            <v-btn
              color="error"
              @click="cerrarSesion"
            >
              Cerrar sesión
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-container>
    </v-main>
  </v-app>
</template>
