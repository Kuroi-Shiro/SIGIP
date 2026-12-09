<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RF-42: entrega registrada hace al menos 30 días y todavía pendiente.
// Requiere php artisan schedule:run cada minuto en el servidor.
Schedule::command('entregas:alertar-pendientes')
    ->dailyAt('08:00')
    ->timezone('America/Chihuahua')
    ->withoutOverlapping();
