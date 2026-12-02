<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CatalogoController extends Controller
{
    /**
     * Administrador: lista todos los productos activos con casillas para elegir cuáles son visibles.
     * Empleado: solo ve (lectura) los productos visibles.
     */
    public function index(Request $request): View
    {
        $esAdmin = $request->user()->rol === 'Administrador';

        $consulta = Producto::with('categoria')->where('activo', true);

        if (! $esAdmin) {
            $consulta->where('visible_catalogo', true);
        }

        $productos = $consulta->orderBy('nombre')->get();

        return view('catalogo.index', [
            'esAdmin' => $esAdmin,
            'productos' => $productos,
            'visibles' => $productos->where('visible_catalogo', true)->count(),
            'idsVisibles' => $productos->where('visible_catalogo', true)->pluck('id')->all(),
        ]);
    }

    /**
     * RF-14: el administrador elige qué productos son visibles en el catálogo.
     */
    public function actualizar(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->rol === 'Administrador',
            403,
            'No cuenta con permisos para modificar el catálogo.'
        );

        $datos = $request->validate([
            'visibles' => ['nullable', 'array'],
            'visibles.*' => [
                'integer',
                'distinct',
                Rule::exists('productos', 'id')->where('activo', true),
            ],
        ], [
            'visibles.array' => 'La selección de productos no es válida.',
            'visibles.*.exists' => 'Uno de los productos seleccionados no existe o está archivado.',
            'visibles.*.integer' => 'La selección de productos no es válida.',
            'visibles.*.distinct' => 'La selección contiene productos repetidos.',
        ]);

        $ids = $datos['visibles'] ?? [];

        try {
            DB::transaction(function () use ($ids) {
                Producto::where('activo', true)->update(['visible_catalogo' => false]);

                if ($ids) {
                    Producto::where('activo', true)->whereIn('id', $ids)->update(['visible_catalogo' => true]);
                }
            });
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo actualizar el catálogo. Inténtelo de nuevo.');
        }

        $total = count($ids);

        return redirect()
            ->route('catalogo.index')
            ->with('exito', $total === 0
                ? 'Catálogo actualizado: no hay productos visibles.'
                : "Catálogo actualizado: {$total} " . ($total === 1 ? 'producto visible.' : 'productos visibles.'));
    }

    /**
     * RF-39: genera y descarga el catálogo en PDF con los productos visibles.
     */
    public function descargar(): RedirectResponse|\Illuminate\Http\Response
    {
        $productos = Producto::enCatalogo()
            ->with('categoria:id,nombre')
            ->orderBy('nombre')
            ->get();

        if ($productos->isEmpty()) {
            return redirect()
                ->route('catalogo.index')
                ->with('error', 'No hay productos visibles en el catálogo para descargar.');
        }

        // Agrupa por categoría (las categorías en orden alfabético; "Sin categoría" al final)
        $grupos = $productos
            ->groupBy(fn ($p) => $p->categoria?->nombre ?? 'Sin categoría')
            ->sortKeysUsing(function ($a, $b) {
                if ($a === 'Sin categoría') return 1;
                if ($b === 'Sin categoría') return -1;
                return strcasecmp($a, $b);
            });

        // Las imágenes se incrustan en base64 para que el PDF no dependa de URLs
        $imagenes = $productos->mapWithKeys(fn ($p) => [$p->id => $this->imagenEmbebida($p->imagen)]);

        try {
            $pdf = Pdf::loadView('catalogo.pdf', [
                'grupos' => $grupos,
                'imagenes' => $imagenes,
                'total' => $productos->count(),
                'fecha' => now()->format('d/m/Y'),
            ])->setPaper('a4');

            return $pdf->download('catalogo-sigip-' . now()->format('Y-m-d') . '.pdf');
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('catalogo.index')
                ->with('error', 'No se pudo generar el catálogo. Inténtelo de nuevo.');
        }
    }

    /**
     * Devuelve la imagen como data URI, o null si no existe, es una URL externa o pesa demasiado.
     */
    private function imagenEmbebida(?string $ruta): ?string
    {
        if (! $ruta || str_starts_with($ruta, 'http')) {
            return null;
        }

        $disco = Storage::disk('public');

        if (! $disco->exists($ruta) || $disco->size($ruta) > 2 * 1024 * 1024) {
            return null;
        }

        $mime = $disco->mimeType($ruta);

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($disco->get($ruta));
    }
}
