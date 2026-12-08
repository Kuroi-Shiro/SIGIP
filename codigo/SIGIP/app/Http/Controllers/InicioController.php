<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class InicioController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route(auth()->check() ? 'dashboard' : 'login');
    }
}