<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../plugins/axios';
import { mensajeError } from '../errores';
import IconoCarro from '../components/IconoCarro.vue';

const router = useRouter();

// El logo está en public/img, se pone en una variable para que Vite no lo procese
const logo = '/img/logo1.png';

// 'clave' entra con correo y contraseña, 'codigo' entra con un código que llega al correo o al teléfono
const modo = ref('clave');

const email = ref('');
const password = ref('');
const destino = ref('');
const codigo = ref('');
const codigoEnviado = ref(false);
const cargando = ref(false);
const error = ref(null);
const aviso = ref(null);

const cambiarModo = () => {
    modo.value = modo.value === 'clave' ? 'codigo' : 'clave';
    error.value = null;
    aviso.value = null;
    codigoEnviado.value = false;
    codigo.value = '';
};

// Guarda la sesión y manda a cada rol a su pantalla
const entrar = (datos) => {
    // El administrador usa el panel /admin, no esta aplicación
    if (datos.usuario.rol === 'administrador') {
        error.value = 'Las cuentas de administrador entran por /admin.';
        return;
    }

    localStorage.setItem('token', datos.token);

    router.push(datos.usuario.rol === 'conductor' ? '/InicioConductor' : '/Buscar');
};

const iniciarSesion = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const respuesta = await api.post('/login', {
            email: email.value,
            password: password.value,
        });

        entrar(respuesta.data);
    } catch (e) {
        error.value = mensajeError(e, 'No fue posible iniciar sesión.');
    } finally {
        cargando.value = false;
    }
};

const enviarCodigo = async () => {
    cargando.value = true;
    error.value = null;
    aviso.value = null;

    try {
        const respuesta = await api.post('/send-otp', { destino: destino.value.trim() });

        aviso.value = respuesta.data.message;
        codigoEnviado.value = true;
        codigo.value = '';
    } catch (e) {
        error.value = mensajeError(e, 'No fue posible enviar el código.');
    } finally {
        cargando.value = false;
    }
};

const verificarCodigo = async () => {
    cargando.value = true;
    error.value = null;

    try {
        const respuesta = await api.post('/verify-otp', {
            destino: destino.value.trim(),
            codigo: codigo.value,
        });

        entrar(respuesta.data);
    } catch (e) {
        error.value = mensajeError(e, 'No fue posible verificar el código.');
    } finally {
        cargando.value = false;
    }
};
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">
        <span class="marca"><IconoCarro />CEIBAGO!</span>
      </v-app-bar-title>
    </v-app-bar>

    <v-main>
      <div class="pagina">
        <img :src="logo" alt="CeibaGo, rápido y seguro" class="logo">

        <div class="caja tarjeta">
          <p class="titulo-caja">Iniciar sesión</p>

          <v-alert v-if="error" color="error" class="mb-4">{{ error }}</v-alert>

          <v-form v-if="modo === 'clave'" @submit.prevent="iniciarSesion">
            <v-text-field v-model="email" label="Correo" type="email" />
            <v-text-field v-model="password" label="Contraseña" type="password" />

            <v-btn type="submit" color="primary" block size="large" :loading="cargando">
              Ingresar
            </v-btn>
          </v-form>

          <v-form v-else @submit.prevent="codigoEnviado ? verificarCodigo() : enviarCodigo()">
            <v-text-field
              v-model="destino"
              label="Correo o teléfono (+504)"
              :disabled="codigoEnviado"
            />

            <template v-if="codigoEnviado">
              <div v-if="aviso" class="exito">{{ aviso }}</div>

              <v-text-field
                v-model="codigo"
                label="Código de 6 dígitos"
                inputmode="numeric"
                maxlength="6"
              />
            </template>

            <v-btn
              type="submit"
              color="primary"
              block
              size="large"
              :loading="cargando"
              :disabled="codigoEnviado && codigo.length !== 6"
            >
              {{ codigoEnviado ? 'Verificar código' : 'Enviar código' }}
            </v-btn>

            <v-btn v-if="codigoEnviado" variant="text" color="oscuro" block class="mt-2" @click="enviarCodigo">
              Enviar otro código
            </v-btn>
          </v-form>

          <v-btn variant="text" color="oscuro" block class="mt-2" @click="cambiarModo">
            {{ modo === 'clave' ? 'Entrar con un código' : 'Entrar con contraseña' }}
          </v-btn>

          <div class="separador">o</div>

          <div class="acciones">
            <v-btn variant="outlined" color="oscuro" block to="/Registro">Crear cuenta</v-btn>
            <v-btn variant="text" color="oscuro" block class="mt-2" to="/RegistroConductor">
              Quiero ser conductor
            </v-btn>
          </div>
        </div>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/login.css"></style>
