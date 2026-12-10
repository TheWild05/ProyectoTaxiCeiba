<script setup>
import { ref } from 'vue';
import api from '../plugins/axios';

const LIMITE_ARCHIVO = 5 * 1024 * 1024; // 5 MB, igual que el backend

const DOCUMENTOS = [
    { campo: 'dni_archivo', texto: 'DNI (foto o PDF)', soloImagen: false },
    { campo: 'licencia_archivo', texto: 'Licencia de conducir (foto o PDF)', soloImagen: false },
    { campo: 'tarjeta_circulacion_archivo', texto: 'Tarjeta de circulación (foto o PDF)', soloImagen: false },
    { campo: 'foto_vehiculo', texto: 'Foto del vehículo', soloImagen: true },
    { campo: 'foto_placa', texto: 'Foto de la placa', soloImagen: true },
];

// Datos personales
const nombre = ref('');
const email = ref('');
const telefono = ref('');
const password = ref('');
const confirmacion = ref('');

// Datos del vehículo
const marca = ref('');
const modelo = ref('');
const anio = ref('');
const color = ref('');
const placa = ref('');

const archivos = ref({});
const cargando = ref(false);
const errores = ref([]);
const registrado = ref(null);

const tiposAceptados = (documento) => {
    return documento.soloImagen
        ? 'image/jpeg,image/png,image/webp'
        : 'application/pdf,image/jpeg,image/png,image/webp';
};

// Revisa los archivos antes de subirlos para no esperar la respuesta del servidor
const revisarArchivos = () => {
    const problemas = [];

    DOCUMENTOS.forEach((documento) => {
        const archivo = archivos.value[documento.campo];

        if (!archivo) {
            problemas.push(`Falta: ${documento.texto}.`);
        } else if (archivo.size > LIMITE_ARCHIVO) {
            problemas.push(`${documento.texto}: el archivo pesa más de 5 MB.`);
        }
    });

    return problemas;
};

const registrar = async () => {
    errores.value = revisarArchivos();

    if (errores.value.length) return;

    cargando.value = true;

    const formulario = new FormData();
    formulario.append('nombre', nombre.value);
    formulario.append('email', email.value);
    formulario.append('password', password.value);
    formulario.append('password_confirmation', confirmacion.value);
    formulario.append('marca', marca.value);
    formulario.append('modelo', modelo.value);
    formulario.append('anio', anio.value);
    formulario.append('color', color.value);
    formulario.append('placa', placa.value);

    if (telefono.value.trim()) {
        formulario.append('telefono', telefono.value.trim());
    }

    DOCUMENTOS.forEach((documento) => {
        formulario.append(documento.campo, archivos.value[documento.campo]);
    });

    try {
        const respuesta = await api.post('/register-conductor', formulario, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        registrado.value = respuesta.data.message;
    } catch (e) {
        const respuesta = e.response?.data;

        if (!e.response) {
            errores.value = ['No hay conexión con el servidor. Revisa tu internet e intenta de nuevo.'];
        } else if (respuesta?.errors) {
            errores.value = Object.values(respuesta.errors).flat();
        } else if (e.response.status === 429) {
            errores.value = ['Hiciste demasiados intentos. Espera un minuto.'];
        } else {
            errores.value = [respuesta?.message ?? 'No fue posible enviar el registro.'];
        }
    } finally {
        cargando.value = false;
    }
};
</script>

<template>
  <v-app>
    <v-app-bar>
      <v-app-bar-title class="titulo-barra">Registro de conductor</v-app-bar-title>
      <template #append>
        <v-btn variant="text" to="/Login">Login</v-btn>
      </template>
    </v-app-bar>

    <v-main>
      <div class="contenido">
        <div v-if="registrado">
          <div class="exito">{{ registrado }}</div>
          <p class="mb-4">
            Revisaremos tus documentos. Cuando tu cuenta esté aprobada podrás iniciar sesión y recibir viajes.
          </p>
          <v-btn block color="primary" to="/Login">Ir a iniciar sesión</v-btn>
        </div>

        <v-form v-else @submit.prevent="registrar">
          <v-alert v-if="errores.length" color="error" class="mb-4">
            <div v-for="mensaje in errores" :key="mensaje">{{ mensaje }}</div>
          </v-alert>

          <p class="titulo-seccion">Tus datos</p>
          <v-text-field v-model="nombre" label="Nombre completo" density="compact" />
          <v-text-field v-model="email" label="Correo" type="email" density="compact" />
          <v-text-field
            v-model="telefono"
            label="Teléfono (opcional)"
            hint="Formato +50499999999"
            inputmode="tel"
            density="compact"
          />
          <v-text-field v-model="password" label="Contraseña" type="password" hint="Mínimo 8 caracteres" density="compact" />
          <v-text-field v-model="confirmacion" label="Confirmar contraseña" type="password" density="compact" />

          <p class="titulo-seccion">Tu vehículo</p>
          <div class="columnas">
            <v-text-field v-model="marca" label="Marca" density="compact" />
            <v-text-field v-model="modelo" label="Modelo" density="compact" />
            <v-text-field v-model="anio" label="Año" inputmode="numeric" maxlength="4" density="compact" />
            <v-text-field v-model="color" label="Color" density="compact" />
          </div>
          <v-text-field v-model="placa" label="Placa" density="compact" @update:model-value="placa = $event.toUpperCase()" />

          <p class="titulo-seccion">Documentos</p>
          <p class="texto-secundario mb-3">Fotos JPG, PNG o WEBP, o PDF. Máximo 5 MB cada uno.</p>

          <v-file-input
            v-for="documento in DOCUMENTOS"
            :key="documento.campo"
            v-model="archivos[documento.campo]"
            :label="documento.texto"
            :accept="tiposAceptados(documento)"
            density="compact"
          />

          <v-btn type="submit" block color="primary" class="mt-2" :loading="cargando">
            Enviar registro
          </v-btn>

          <v-btn variant="text" color="oscuro" block class="mt-2" to="/Login">
            Ya tengo cuenta
          </v-btn>
        </v-form>
      </div>
    </v-main>
  </v-app>
</template>

<style scoped src="../../css/registroconductor.css"></style>
