<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarCategoriaRequest;
use App\Http\Requests\GuardarCategoriaRequest;
use App\Models\Categoria;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Concerns\FiltraListados;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CategoriaController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        $buscar = $this->texto($request);

        $aplicar = fn ($consulta) => $consulta->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
            $w->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('descripcion', 'like', "%{$buscar}%");
        }));

        $categorias = $aplicar(Categoria::withCount('productos')->where('activo', true))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $archivadas = $aplicar(Categoria::withCount('productos')->where('activo', false))
            ->orderBy('nombre')
            ->get();

        return view('categorias.index', [
            'categorias' => $categorias,
            'archivadas' => $archivadas,
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }


    public function create(): View
    {
        return view('categorias.create');

    }


    public function store(GuardarCategoriaRequest $request): RedirectResponse
    {
        try {
            Categoria::create([...$request->validated(), 'activo' => true]);
        } catch (Throwable $e) {
            return $this->falloAlGuardar($e, 'registrar');
        }

        return redirect()->route('categorias.index')->with('exito', 'Categoría registrada.');
    }
    
    public function show(Categoria $categoria): View
    {
        $categoria->load('productos');

        return view('categorias.show', compact('categoria'));
    }

    public function edit(Categoria $categoria): View
    {
        return view('categorias.edit', compact('categoria'));

    }

    public function update(ActualizarCategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        try {
            $categoria->update($request->validated());
        } catch (Throwable $e) {
            return $this->falloAlGuardar($e, 'actualizar');
        }

        return redirect()->route('categorias.index')->with('exito', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        // Incluye productos activos y archivados: ambos conservarán sus datos.
        $productosAfectados = $categoria->productos()->count();

        try {
            // La FK de productos.categoria_id usa nullOnDelete().
            $categoria->delete();
        } catch (Throwable $e) {
            return $this->falloAlGuardar($e, 'eliminar');
        }

        $respuesta = redirect()->route('categorias.index');

        if ($productosAfectados === 0) {
            return $respuesta->with('exito', 'Categoría eliminada correctamente. No tenía productos asociados.');
        }

        $mensaje = $productosAfectados === 1
            ? 'Categoría eliminada. 1 producto se conservó y quedó sin categoría.'
            : "Categoría eliminada. {$productosAfectados} productos se conservaron y quedaron sin categoría.";

        return $respuesta
            ->with('exito', $mensaje)
            ->with('productos_sin_categoria_despues_eliminar', $productosAfectados);
    }



    public function archivar(Categoria $categoria): RedirectResponse
    {
        if (!$categoria->activo) {
            return redirect()
                ->route('categorias.index')
                ->with('error', 'La categoría ya se encuentra archivada.');
        }

        try{
            $categoria->update(['activo' => false,]);
        } catch (Throwable $e){
            return $this->falloAlGuardar($e, 'archivar');
        }

        return redirect()
            ->route('categorias.index')
            ->with('exito', 'Categoría archivada.');
    }

    public function restaurar(Categoria $categoria): RedirectResponse
    {
        if ($categoria->activo) {
            return redirect()
                ->route('categorias.index')
                ->with('error', 'La categoría ya se encuentra activa.');
        }

        try{
            $categoria->update(['activo' => true]);
        } catch (Throwable $e){
            return $this->falloAlGuardar($e, 'restaurar');
        }

        return redirect()
            ->route('categorias.index')
            ->with('exito', 'Categoría restaurada.');
    }

    private function falloAlGuardar(Throwable $e, string $accion): RedirectResponse
    {
        Log::error("Categorías: error al {$accion}", ['mensaje' => $e->getMessage()]);

        // SQLSTATE 23000 = violación de integridad (p. ej. nombre duplicado por doble envío)
        $mensaje = ($e instanceof QueryException && $e->getCode() === '23000')
            ? 'No se pudo completar la operación porque entra en conflicto con otros datos (por ejemplo, un nombre ya registrado).'
            : "Ocurrió un error al {$accion} la categoría. Inténtelo de nuevo.";

        return back()->withInput()->with('error', $mensaje);
    }
}