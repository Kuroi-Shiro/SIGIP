<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogoController extends Controller
{
    /**
     * Devuelve el catálogo público de productos activos.
     */
    public function index(): AnonymousResourceCollection
    {
        $productos = Producto::query()
            ->with('categoria')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return ProductoResource::collection($productos);
    }
}