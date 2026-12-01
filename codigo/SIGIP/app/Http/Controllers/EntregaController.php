<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Http\Requests\ActualizarEntregaRequest;
use App\Http\Requests\GuardarEntregaRequest;
use Illuminate\Support\Facades\DB;

class EntregaController extends Controller
{
    public function index(): View
    {
        $consulta = Entrega::with(['usuario', 'productos']);
        if (auth()->user()->rol !== 'Administrador') $consulta->where('usuario_id', auth()->id());
        $entregas = $consulta->orderByDesc('fecha_entrega')->paginate(10);

        return view('entregas.index', compact('entregas'));
    }



    public function create(): View
    {
        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('entregas.create', compact('productos'));
    }



    public function store(GuardarEntregaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        if (auth()->user()->rol !== 'Administrador') {
            $datos['usuario_id'] = auth()->id();
        }

        $productosSolicitud = $datos['productos'];
        unset($datos['productos']);

        DB::transaction(function () use ($datos, $productosSolicitud) {
            $entrega = Entrega::create($datos);

            $productos = [];

            foreach ($productosSolicitud as $producto) {
                $productos[$producto['producto_id']] = [
                    'cantidad' => $producto['cantidad'],
                ];
            }

            $entrega->productos()->sync($productos);
        });

        return redirect()
            ->route('entregas.index')
            ->with('exito', 'Entrega registrada correctamente.');
    }



    public function show(Entrega $entrega): View
    {
        abort_unless(auth()->user()->rol === 'Administrador' || $entrega->usuario_id == auth()->id(), 403);

        $entrega->load(['usuario', 'productos']);

        return view('entregas.show', compact('entrega'));
    }



    public function edit(Entrega $entrega): View
    {
        abort_unless(auth()->user()->rol === 'Administrador' || $entrega->usuario_id == auth()->id(), 403);

        $entrega->load('productos');

        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'entregas.edit',
            compact('entrega', 'productos')
        );
    }



    public function update( ActualizarEntregaRequest $request, Entrega $entrega): RedirectResponse 
    {
        abort_unless(auth()->user()->rol === 'Administrador' || $entrega->usuario_id == auth()->id(), 403);

        $datos = $request->validated();

        $productosSolicitud = $datos['productos'];
        unset($datos['productos']);

        DB::transaction(function () use (
            $datos,
            $productosSolicitud,
            $entrega
        ) {
            $entrega->update($datos);

            $productos = [];

            foreach ($productosSolicitud as $producto) {
                $productos[$producto['producto_id']] = [
                    'cantidad' => $producto['cantidad'],
                ];
            }

            $entrega->productos()->sync($productos);
        });

        return redirect()
            ->route('entregas.index')
            ->with('exito', 'Entrega actualizada correctamente.');
    }



    public function destroy(Entrega $entrega): RedirectResponse
    {
        abort_unless(auth()->user()->rol === 'Administrador', 403);
        $entrega->productos()->detach();

        $entrega->delete();

        return redirect()
            ->route('entregas.index')
            ->with('exito', 'Entrega eliminada.');
    }
}