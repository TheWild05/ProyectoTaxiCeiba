<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';

const router = useRouter();

const email = ref('');
const password = ref('');
const cargando = ref(false);
const error = ref(null);

const iniciarSesion = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const respuesta = await api.post('/login', {
            email: email.value,
            password: password.value,
        });

        
        localStorage.setItem('token', respuesta.data.token);

        router.push('/Inicio');
    } catch (e) {
  
        error.value = e.response?.data?.message ?? 'No fue posible iniciar sesión.';
    } finally {
        cargando.value = false;
    }
};
</script>

<template>
  <v-app>
    <v-main>
      <v-container>
        <v-card max-width="400" class="mx-auto mt-10">
          <v-card-title>
            Iniciar sesión
          </v-card-title>

          <v-card-text>
            <v-alert
              v-if="error"
              color="error"
              class="mb-4"
            >
              {{ error }}
            </v-alert>

            <v-form @submit.prevent="iniciarSesion">
              <v-text-field
                v-model="email"
                label="Correo"
                type="email"
              />

              <v-text-field
                v-model="password"
                label="Contraseña"
                type="password"
              />

              <v-btn
                type="submit"
                color="primary"
                block
                :loading="cargando"
              >
                Ingresar
              </v-btn>

              <v-btn
                variant="text"
                block
                class="mt-2"
                to="/Registro"
              >
                Crear cuenta
              </v-btn>

              <v-btn
                variant="text"
                color="oscuro"
                block
                to="/RegistroConductor"
              >
                Quiero ser conductor
              </v-btn>
            </v-form>
          </v-card-text>
        </v-card>
      </v-container>
    </v-main>
  </v-app>
</template>
