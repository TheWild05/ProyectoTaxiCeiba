<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\AsignacionViaje;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RESPALDO DIARIO DE LA BASE DE DATOS
Schedule::command('respaldo:crear')
    ->dailyAt('02:00')
    ->timezone('America/Tegucigalpa');

// ASIGNACION AUTOMATICA DE VIAJES
Schedule::call(function () {

    app(AsignacionViaje::class)->actualizarPendientes();

})->name('asignacion-viajes')
    ->everyFiveSeconds()
    ->withoutOverlapping(1);