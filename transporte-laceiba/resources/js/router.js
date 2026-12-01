import { createRouter, createWebHistory } from 'vue-router';

// Busca todos los archivos .vue dentro de la carpeta Pages
const paginas = import.meta.glob('./Pages/**/*.vue');

// Convierte cada archivo en una ruta. Ejemplo: Pages/Login.vue -> /Login
const rutas = Object.entries(paginas).map(([archivo, componente]) => {

    let ruta = archivo
        .replace('./Pages', '')
        .replace(/\.vue$/, '');

    ruta = ruta.replace(/\/index$/, '') || '/';

    return {
        path: ruta,
        component: componente,
    };
});

const router = createRouter({
    history: createWebHistory(),
    routes: rutas,
});

export default router;
