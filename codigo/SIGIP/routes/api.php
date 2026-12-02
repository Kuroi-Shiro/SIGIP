<?php

use App\Http\Controllers\Api\CatalogoController;
use Illuminate\Support\Facades\Route;

Route::get('/catalogo', [CatalogoController::class, 'index'])
    ->name('api.catalogo.index');