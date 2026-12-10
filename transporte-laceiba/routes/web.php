<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/Login');
});

// Páginas de Vue: todas cargan app.blade.php y vue-router decide qué componente mostrar
$paginas = [
    // Generales
    'Login', 'Registro', 'Inicio', 'Seguimiento',
    // Pasajero
    'Buscar', 'EsperaViaje', 'MisViajes', 'CalificarViaje', 'CompartirViaje',
    'Tarjetas', 'Notificaciones', 'Reclamos',
    // Conductor
    'RegistroConductor', 'InicioConductor', 'Solicitudes', 'ViajeConductor',
    'Ganancias', 'Retiros',
];

foreach ($paginas as $pagina) {
    Route::get('/' . $pagina, function () {
        return view('app');
    });
}
