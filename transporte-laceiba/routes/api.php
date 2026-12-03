<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConductorController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\ViajeController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\RetiroController;
use App\Http\Controllers\Api\SolicitudController;
use App\Http\Controllers\UsuarioController;

Route::get('/prueba', function () {
    return response()->json([
        'message' => 'API Transporte La Ceiba funcionando'
    ]);
});


Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1');


    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');


    Route::post('/send-otp', [OtpController::class, 'sendOtp'])
        ->middleware('throttle:3,5');

    Route::post('/verify-otp', [OtpController::class, 'verifyOtp'])
        ->middleware('throttle:10,5');

// Rutas autenticadas
    Route::middleware('auth:sanctum')->group(function () {

    // CRUD DE USUARIOS
    Route::apiResource('usuarios', UsuarioController::class);

    // CERRAR SESION
    Route::post('/logout', [AuthController::class, 'logout']);

    // PERFIL 
    Route::get('/profile', [AuthController::class, 'profile']);

    Route::middleware('pasajero')->group(function () {

        // CONDUCTORES DISPONIBLES
        Route::get('/conductores', [ConductorController::class, 'index']);

        // TARIFA ESTIMADA
        Route::get('/tarifa', [ViajeController::class, 'estimar']);

        // VIAJES
        Route::get('/viajes', [ViajeController::class, 'index']);

        Route::get('/viajes/{id}', [ViajeController::class, 'show']);

        Route::post('/viajes', [ViajeController::class, 'store']);

        Route::patch('/viajes/{id}/estado', [ViajeController::class, 'updateEstado']);

        Route::patch('/viajes/{id}/cancelar', [ViajeController::class, 'cancelar']);

        // PAGOS
        Route::get('/pagos', [PagoController::class, 'index']);

        Route::get('/pagos/{id}', [PagoController::class, 'show']);

        Route::post('/pagos', [PagoController::class, 'store']);

        Route::patch('/pagos/{id}/estado', [PagoController::class, 'updateEstado']);

    });

    Route::middleware('conductor')->group(function () {

        Route::get('/solicitudes', [SolicitudController::class, 'index']);

    });

    Route::get('/retiros', [RetiroController::class, 'index']);

    Route::get('/retiros/{id}', [RetiroController::class, 'show']);

    Route::post('/retiros', [RetiroController::class, 'store']);

    Route::patch('/retiros/{id}/estado', [RetiroController::class, 'updateEstado']);

});
