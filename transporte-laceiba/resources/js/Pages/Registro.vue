<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';

const router = useRouter();

const nombre = ref('');
const email = ref('');
const telefono = ref('');
const password = ref('');
const confirmacion = ref('');
const cargando = ref(false);
const errores = ref([]);

const registrar = async () => {
    cargando.value = true;
    errores.value = [];

    try {
        await api.post('/register', {
            nombre: nombre.value,
            email: email.value,
            telefono: telefono.value,
            password: password.value,
            password_confirmation: confirmacion.value,
        });

        router.push('/Login');
    } catch (e) {
        const respuesta = e.response?.data;

        if (respuesta?.errors) {
            errores.value = Object.values(respuesta.errors).flat();
        } else {
            errores.value = [respuesta?.message ?? 'No fue posible crear la cuenta.'];
        }
        console.error(e);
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
            Crear cuenta
          </v-card-title>

          <v-card-text>
            <v-alert
              v-if="errores.length"
              color="error"
              class="mb-4"
            >
              <div v-for="mensaje in errores" :key="mensaje">
                {{ mensaje }}
              </div>
            </v-alert>

            <v-form @submit.prevent="registrar">
              <v-text-field
                v-model="nombre"
                label="Nombre completo"
              />

              <v-text-field
                v-model="email"
                label="Correo"
                type="email"
              />

              <v-text-field
                v-model="telefono"
                label="Teléfono (opcional)"
                hint="Formato +50499999999"
              />

              <v-text-field
                v-model="password"
                label="Contraseña"
                type="password"
              />

              <v-text-field
                v-model="confirmacion"
                label="Confirmar contraseña"
                type="password"
              />

              <v-btn
                type="submit"
                color="primary"
                block
                :loading="cargando"
              >
                Registrarme
              </v-btn>

              <v-btn
                variant="text"
                block
                class="mt-2"
                to="/Login"
              >
                Ya tengo cuenta
              </v-btn>
            </v-form>
          </v-card-text>
        </v-card>
      </v-container>
    </v-main>
  </v-app>
</template>
