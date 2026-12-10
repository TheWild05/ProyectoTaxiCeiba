// Mensaje que se le muestra al usuario cuando falla una petición
export const mensajeError = (e, porDefecto) => {
    if (!e.response) {
        return 'No hay conexión con el servidor. Revisa tu internet e intenta de nuevo.';
    }

    const datos = e.response.data;

    // Los errores de validación traen una lista; se muestra el primero
    if (e.response.status === 422 && datos?.errors) {
        return Object.values(datos.errors).flat()[0];
    }

    if (e.response.status === 404) {
        return 'No encontramos lo que buscas.';
    }

    if (e.response.status === 429) {
        return 'Hiciste demasiados intentos. Espera un momento.';
    }

    return datos?.message ?? porDefecto;
};

// Si el token ya no sirve, se borra y se vuelve al login.
// Si el usuario entró a una pantalla de otro rol, se le manda a la suya
export const sesionVencida = (e, router) => {
    const mensaje = e.response?.data?.message ?? '';

    if (e.response?.status === 403 && mensaje === 'Acceso exclusivo para pasajeros') {
        router.push('/InicioConductor');
        return true;
    }

    if (e.response?.status === 403 && mensaje === 'Acceso exclusivo para conductores') {
        router.push('/Buscar');
        return true;
    }

    if (e.response?.status !== 401) return false;

    localStorage.removeItem('token');
    router.push('/Login');

    return true;
};
