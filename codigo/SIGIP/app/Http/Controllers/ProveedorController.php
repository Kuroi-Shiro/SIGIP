<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraListados;
use App\Http\Requests\ActualizarProveedorRequest;
use App\Http\Requests\GuardarProveedorRequest;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        $buscar = $this->texto($request);

        // La búsqueda se aplica tanto a activos como a archivados
        $aplicar = fn ($consulta) => $consulta
            ->withCount('productos')
            ->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
                $w->where('nombre', 'like', "%{$buscar}%")
                    ->orWhere('telefono', 'like', "%{$buscar}%")
                    ->orWhere('email', 'like', "%{$buscar}%")
                    ->orWhere('direccion', 'like', "%{$buscar}%");
            }));

        $proveedores = $aplicar(Proveedor::where('activo', true))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $archivados = $aplicar(Proveedor::where('activo', false))
            ->orderBy('nombre')
            ->get();

        return view('proveedores.index', [
            'proveedores' => $proveedores,
            'archivados' => $archivados,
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

        try {
            DB::transaction(function () use ($datos, $productos) {
                $proveedor = Proveedor::create($datos);

                $proveedor->productos()->sync($productos);
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No fue posible registrar el proveedor por un problema con la base de datos.'
                );
        }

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

    public function update(
        ActualizarProveedorRequest $request,
        Proveedor $proveedor
    ): RedirectResponse {
        $datos = $request->validated();

        $productos = $datos['producto_ids'];
        unset($datos['producto_ids']);

        try {
            DB::transaction(function () use ($proveedor, $datos, $productos) {
                $proveedor->update($datos);

                $proveedor->productos()->sync($productos);
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No fue posible actualizar el proveedor por un problema con la base de datos.'
                );
        }

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor actualizado correctamente.');
    }

    public function destroy(Proveedor $proveedor): RedirectResponse
    {
        try {
            DB::transaction(function () use ($proveedor) {
                $proveedor->productos()->detach();

                $proveedor->delete();
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()->with(
                'error',
                'No fue posible eliminar el proveedor. Comprueba que no existan restricciones que impidan eliminarlo.'
            );
        }

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor eliminado.');
    }

    public function archivar(Proveedor $proveedor): RedirectResponse
    {
        if (! $proveedor->activo) {
            return redirect()
                ->route('proveedores.index')
                ->with('error', 'El proveedor ya se encuentra archivado.');
        }

        try {
            $proveedor->update([
                'activo' => false,
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return back()->with(
                'error',
                'No fue posible archivar el proveedor por un problema con la base de datos.'
            );
        }

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor archivado.');
    }

    public function restaurar(Proveedor $proveedor): RedirectResponse
    {
        if ($proveedor->activo) {
            return redirect()
                ->route('proveedores.index')
                ->with('error', 'El proveedor ya se encuentra activo.');
        }

        $proveedor->update([
            'activo' => true,
        ]);

        return redirect()
            ->route('proveedores.index')
            ->with('exito', 'Proveedor restaurado.');
    }
}
