<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EntregaResource;
use App\Models\Entrega;

class EntregaController extends Controller
{
    /**
     * Devuelve una entrega específica con sus relaciones.
     */
    public function show(Entrega $entrega): EntregaResource
    {
        $entrega->load([
            'usuario',
            'productos',
        ]);

        return new EntregaResource($entrega);
    }
}