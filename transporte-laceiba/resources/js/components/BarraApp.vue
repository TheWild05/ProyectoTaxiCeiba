<script setup>
import { ref } from 'vue';
import IconoCarro from './IconoCarro.vue';
import IconoMenu from './IconoMenu.vue';
import MenuLateral from './MenuLateral.vue';

// Sin título se muestra la marca (pantallas principales)
defineProps({
    titulo: { type: String, default: '' },
});

const menu = ref(false);
</script>

<template>
  <v-app-bar>
    <v-app-bar-title class="titulo-barra">
      <span v-if="!titulo" class="marca"><IconoCarro />CEIBAGO!</span>
      <template v-else>{{ titulo }}</template>
    </v-app-bar-title>

    <template #append>
      <v-btn icon variant="text" class="boton-menu" aria-label="Abrir menú" @click="menu = true">
        <IconoMenu />
      </v-btn>
    </template>
  </v-app-bar>

  <MenuLateral v-model="menu" />
</template>
