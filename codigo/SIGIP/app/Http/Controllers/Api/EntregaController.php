<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EntregaResource;
use App\Models\Entrega;
use Illuminate\Support\Facades\Gate;

class EntregaController extends Controller
{
    public function show(Entrega $entrega): EntregaResource
    {
        Gate::authorize('view', $entrega);

        $entrega->load([
            'usuario',
            'productos',
        ]);

        return new EntregaResource($entrega);
    }
}