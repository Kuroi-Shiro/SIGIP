<?php

use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\EntregaController;
use Illuminate\Support\Facades\Route;

Route::get('/catalogo', [CatalogoController::class, 'index'])
    ->name('api.catalogo.index');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/entregas/{entrega}', [EntregaController::class, 'show'])
        ->name('api.entregas.show');
});