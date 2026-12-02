<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\ActualizarProveedorRequest;
use App\Http\Requests\GuardarProveedorRequest;
use App\Http\Controllers\Concerns\FiltraListados;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        $buscar = $this->texto($request);

        $proveedores = Proveedor::withCount('productos')
            ->where('activo', true)
            ->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
                $w->where('nombre', 'like', "%{$buscar}%")
                    ->orWhere('telefono', 'like', "%{$buscar}%")
                    ->orWhere('email', 'like', "%{$buscar}%")
                    ->orWhere('direccion', 'like', "%{$buscar}%");
            }))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('proveedores.index', [
            'proveedores' => $proveedores,
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }



    public function create(): View
    {
        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

            
        return view('proveedores.create', compact('productos'));
    }



    public function store(GuardarProveedorRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $productos = $datos['producto_ids'];
        unset($datos['producto_ids']);

        $datos['activo'] = true;

        $proveedor = Proveedor::create($datos);

        $proveedor->productos()->sync($productos);

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor registrado correctamente.');
    }



    public function show(Proveedor $proveedor): View
    {
        $proveedor->load('productos');

        return view('proveedores.show', compact('proveedor'));
    }



    public function edit(Proveedor $proveedor): View
    {
        $proveedor->load('productos');

        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'proveedores.edit',
            compact('proveedor', 'productos')
        );
    }



    public function update( ActualizarProveedorRequest $request, Proveedor $proveedor ): RedirectResponse 
    {
        $datos = $request->validated();

        $productos = $datos['producto_ids'];
        unset($datos['producto_ids']);

        $proveedor->update($datos);

        $proveedor->productos()->sync($productos);

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor actualizado correctamente.');
    }



    public function destroy(Proveedor $proveedor): RedirectResponse
    {
        $proveedor->productos()->detach();

        $proveedor->delete();

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor eliminado.');
    }



    public function archivar(Proveedor $proveedor): RedirectResponse
    {
        if (!$proveedor->activo) {
            return redirect()
                ->route('proveedores.index')
                ->with('error', 'El proveedor ya se encuentra archivado.');
        }

        $proveedor->update([
            'activo' => false,
        ]);

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor archivado.');
    }
}