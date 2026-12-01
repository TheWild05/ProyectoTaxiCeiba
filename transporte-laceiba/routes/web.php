<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/Login');
});

// Páginas de Vue: las dos cargan app.blade.php y vue-router decide qué componente mostrar
Route::get('/Login', function () {
    return view('app');
});

Route::get('/Inicio', function () {
    return view('app');
});
