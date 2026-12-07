<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Respaldo diario de la base de datos a las 2:00 a. m. (hora de Honduras)
Schedule::command('respaldo:crear')
    ->dailyAt('02:00')
    ->timezone('America/Tegucigalpa');
