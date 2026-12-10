<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Concerns\FiltraListados;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\ActualizarProductoRequest;
use App\Http\Requests\GuardarProductoRequest;

class ProductoController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        $buscar = $this->texto($request);
        $categoriaId = $this->entero($request, 'categoria_id');
        $sinCategoria = $request->query('categoria_id') === 'sin_categoria';
        $stock = $this->opcion($request, 'stock', ['bajo', 'sin']);

        // Búsqueda y categoría se aplican a activos y archivados
        $aplicar = function ($consulta) use ($buscar, $categoriaId, $sinCategoria) {
            $consulta->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
                $w->where('nombre', 'like', "%{$buscar}%")
                    ->orWhere('codigo', 'like', "%{$buscar}%")
                    ->orWhere('descripcion', 'like', "%{$buscar}%");
            }));
            $consulta->when($sinCategoria, fn ($q) => $q->whereNull('categoria_id'));
            $consulta->when(! $sinCategoria && $categoriaId !== null, fn ($q) => $q->where('categoria_id', $categoriaId));

            return $consulta;
        };

        $productos = $aplicar(Producto::with('categoria')->where('activo', true))
            ->when($stock === 'sin', fn ($q) => $q->where('stock_actual', 0))
            ->when($stock === 'bajo', fn ($q) => $q->where('stock_actual', '>', 0)
                ->whereColumn('stock_actual', '<=', 'stock_minimo'))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $archivados = $aplicar(Producto::where('activo', false))->orderBy('nombre')->get();

        // El componente x-filtro-select acepta claves de texto y numéricas.
        $categoriasFiltro = ['sin_categoria' => 'Sin categoría']
            + Categoria::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id')->all();

        return view('productos.index', [
            'productos' => $productos,
            'archivados' => $archivados,
            'categoriasFiltro' => $categoriasFiltro,
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }

    public function create(): View
    {
        $categorias = Categoria::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('productos.create', compact('categorias'));
    }

    public function store(GuardarProductoRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $datos['imagen'] = $request->file('imagen')->store('productos', 'public');

        $datos['activo'] = true;

        Producto::create($datos);

        return redirect()
            ->route('productos.index')
            ->with('exito', 'Producto registrado correctamente.');
    }

    public function show(Producto $producto): View
    {
        $producto->load(['categoria', 'proveedores']);
        $producto->loadCount(['movimientos', 'entregas']);

        return view('productos.show', compact('producto'));
    }

    public function edit(Producto $producto): View
    {
        $categorias = Categoria::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('productos.edit', compact('producto', 'categorias'));
    }

    public function update(ActualizarProductoRequest $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validated();

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }

            $datos['imagen'] = $request->file('imagen')->store('productos', 'public');
        } else {
            unset($datos['imagen']);
        }

        $producto->update($datos);

        return redirect()
            ->route('productos.index')
            ->with('exito', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        // movimientos y entregas referencian al producto (restrictOnDelete): se archiva en su lugar
        if ($producto->movimientos()->exists() || $producto->entregas()->exists()) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'No se puede eliminar un producto con movimientos o entregas. Archívalo en su lugar.');
        }

        $rutaImagen = $producto->imagenEsLocal() ? $producto->imagen : null;

        try {
            $producto->delete();
        } catch (QueryException $e) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'No es posible eliminar el producto porque tiene registros relacionados.');
        }

        if ($rutaImagen) {
            try {
                if (! Storage::disk('public')->delete($rutaImagen)) {
                    return redirect()
                        ->route('productos.index')
                        ->with('advertencia', 'Producto eliminado, pero no fue posible eliminar su imagen del almacenamiento.');
                }
            } catch (\League\Flysystem\FilesystemException $exception) {
                report($exception);

                return redirect()
                    ->route('productos.index')
                    ->with('advertencia', 'Producto eliminado, pero no fue posible eliminar su imagen del almacenamiento.');
            }
        }

        return redirect()
            ->route('productos.index')
            ->with('exito', 'Producto eliminado.');
    }

    public function archivar(Producto $producto): RedirectResponse
    {
        if (!$producto->activo) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'El producto ya se encuentra archivado.');
        }

        $producto->update([
            'activo' => false,
        ]);

        return redirect()
            ->route('productos.index')
            ->with('exito', 'Producto archivado.');
    }

    public function restaurar(Producto $producto): RedirectResponse
    {
        if ($producto->activo) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'El producto ya se encuentra activo.');
        }

        $producto->update([
            'activo' => true,
        ]);

        return redirect()
            ->route('productos.index')
            ->with('exito', 'Producto restaurado.');
    }
}
