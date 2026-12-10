// Avisos del navegador (la ventanita del sistema)

const disponible = () => 'Notification' in window;

export const permisoAvisos = () => (disponible() ? Notification.permission : 'denied');

export const pedirPermisoAvisos = async () => {
    if (!disponible()) return 'denied';

    return Notification.requestPermission();
};

export const mostrarAviso = (texto) => {
    if (permisoAvisos() !== 'granted') return;

    new Notification('CEIBAGO!', { body: texto, icon: '/img/logo1.png' });
};
