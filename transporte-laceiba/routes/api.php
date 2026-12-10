<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConductorController;
use App\Http\Controllers\Api\EstadoController;
use App\Http\Controllers\Api\MetodoPagoController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\ViajeController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\ReclamoController;
use App\Http\Controllers\Api\RetiroController;
use App\Http\Controllers\Api\SolicitudController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\CalificacionController;
use App\Http\Controllers\Api\GananciasConductorController;
use App\Http\Controllers\Api\ViajeCompartidoController;

// ESTADO DEL SISTEMA
Route::get('/estado', EstadoController::class)
    ->middleware('throttle:60,1');

// PRUEBA DE API
Route::get('/prueba', function () {
    return response()->json([
        'message' => 'API Transporte La Ceiba funcionando'
    ]);
});

// SEGUIMIENTO PUBLICO MEDIANTE TOKEN
Route::get('/seguimiento/{token}', [
    ViajeCompartidoController::class, 'consultar'
])->middleware('throttle:30,1');

// REGISTRO DE PASAJEROS
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1');

// REGISTRO DE CONDUCTORES
Route::post('/register-conductor', [AuthController::class, 'registerConductor'])
    ->middleware('throttle:5,1');

// INICIAR SESION
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// OTP
Route::post('/send-otp', [OtpController::class, 'sendOtp'])
    ->middleware('throttle:3,5');

Route::post('/verify-otp', [OtpController::class, 'verifyOtp'])
    ->middleware('throttle:10,5');

// RUTAS AUTENTICADAS
Route::middleware('auth:sanctum')->group(function () {

    // CERRAR SESION
    Route::post('/logout', [AuthController::class, 'logout']);

    // PERFIL
    Route::get('/profile', [AuthController::class, 'profile']);

    // CALIFICACIONES DE PASAJEROS Y CONDUCTORES
    Route::post('/viajes/{id}/calificar', [
        CalificacionController::class, 'store'
    ])->middleware('throttle:10,1');

    // RUTAS DEL PASAJERO
    Route::middleware('pasajero')->group(function () {

        // NOTIFICACIONES
        Route::get('/notificaciones', [
            NotificacionController::class, 'index'
        ]);

        Route::patch('/notificaciones/leer-todas', [
            NotificacionController::class, 'marcarTodasLeidas'
        ]);

        Route::patch('/notificaciones/{id}/leer', [
            NotificacionController::class, 'marcarLeida'
        ]);

        // CONDUCTORES DISPONIBLES
        Route::get('/conductores', [ConductorController::class, 'index']);

        // TARIFA ESTIMADA
        Route::get('/tarifa', [ViajeController::class, 'estimar']);

        // VIAJES
        Route::get('/viajes', [ViajeController::class, 'index']);

        Route::get('/viajes/{id}', [ViajeController::class, 'show']);

        Route::post('/viajes', [ViajeController::class, 'store']);

        Route::patch('/viajes/{id}/cancelar', [ViajeController::class, 'cancelar']);

        Route::post('/viajes/{id}/compartir', [
            ViajeCompartidoController::class, 'generar'
        ])->middleware('throttle:5,1');

        // PAGOS
        Route::get('/pagos', [PagoController::class, 'index']);

        Route::get('/pagos/{id}', [PagoController::class, 'show']);

        Route::post('/pagos', [PagoController::class, 'store']);

        // TARJETAS GUARDADAS
        Route::get('/tarjetas', [MetodoPagoController::class, 'index']);

        Route::post('/tarjetas', [MetodoPagoController::class, 'store']);

        Route::patch('/tarjetas/{id}/predeterminada', [
            MetodoPagoController::class, 'predeterminada'
        ]);

        Route::delete('/tarjetas/{id}', [MetodoPagoController::class, 'destroy']);

        // RECLAMOS
        Route::get('/reclamos', [ReclamoController::class, 'index']);

        Route::post('/reclamos', [ReclamoController::class, 'store']);

    });

    // RUTAS DEL CONDUCTOR
    Route::middleware('conductor')->group(function () {

        // DISPONIBILIDAD
        Route::patch('/conductor/disponibilidad', [
            ConductorController::class, 'disponibilidad'
        ])->middleware('throttle:10,1');

        // UBICACION
        Route::patch('/conductor/ubicacion', [
            ConductorController::class, 'ubicacion'
        ])->middleware('throttle:60,1');

        // VIAJE ACTIVO DEL CONDUCTOR
        Route::get('/conductor/viaje-actual', [
            ViajeController::class, 'viajeActual'
        ]);

        // SOLICITUDES DE VIAJES
        Route::get('/solicitudes', [SolicitudController::class, 'index']);

        Route::patch('/solicitudes/{id}/aceptar', [
            SolicitudController::class, 'aceptar'
        ]);

        Route::patch('/solicitudes/{id}/rechazar', [
            SolicitudController::class, 'rechazar'
        ]);

        // REGISTRAR LLEGADA
        Route::patch('/viajes/{id}/llegada', [
            ViajeController::class, 'registrarLlegada'
        ]);

        // CAMBIAR ESTADO DEL VIAJE
        Route::patch('/viajes/{id}/estado', [
            ViajeController::class, 'updateEstado'
        ]);

        // CANCELAR VIAJE
        Route::patch('/viajes/{id}/cancelar-conductor', [
            ViajeController::class, 'cancelarConductor'
        ]);

        // GANANCIAS
        Route::get('/conductor/ganancias', [
            GananciasConductorController::class, 'index'
        ]);

        // SALDO Y CUENTA BANCARIA
        Route::get('/saldo', [RetiroController::class, 'saldo']);

        Route::put('/cuenta-bancaria', [RetiroController::class, 'guardarCuenta']);

        // RETIROS
        Route::get('/retiros', [RetiroController::class, 'index']);

        Route::get('/retiros/{id}', [RetiroController::class, 'show']);

        Route::post('/retiros', [RetiroController::class, 'store']);

    });

    // ALERTA DE EMERGENCIA PARA PARTICIPANTES DE VIAJES ACTIVOS
    Route::post('/viajes/{id}/emergencia', [
        ViajeCompartidoController::class, 'emergencia'
    ])->middleware('throttle:3,1');

});