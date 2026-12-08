<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraListados;
use App\Http\Requests\ActualizarMovimientoRequest;
use App\Http\Requests\GuardarMovimientoRequest;
use App\Jobs\EnviarAlertaStockBajo;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MovimientoController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Movimiento::class);

        $esAdmin = auth()->user()->rol === 'Administrador';

        $buscar = $this->texto($request);
        $tipo = $this->opcion($request, 'tipo', ['entrada', 'salida']);
        $estado = $this->opcion($request, 'estado', ['activo', 'cancelado']);
        $desde = $this->fecha($request, 'desde');
        $hasta = $this->fecha($request, 'hasta');

        $consulta = Movimiento::with(['producto', 'usuario']);

        if (! $esAdmin) {
            $consulta->where('usuario_id', auth()->id());
        }

        $consulta
            ->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar, $esAdmin) {
                $w->whereHas('producto', fn ($p) => $p->where(function ($x) use ($buscar) {
                    $x->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('codigo', 'like', "%{$buscar}%");
                }))
                    ->orWhere('observaciones', 'like', "%{$buscar}%");

                if (ctype_digit($buscar)) {
                    $w->orWhere('id', (int) $buscar);
                }

                if ($esAdmin) {
                    $w->orWhereHas('usuario', fn ($u) => $u->where('nombre', 'like', "%{$buscar}%"));
                }
            }))
            ->when($tipo !== null, fn ($q) => $q->where('tipo', $tipo))
            ->when($estado !== null, fn ($q) => $q->where('estado', $estado))
            ->when($desde !== null, fn ($q) => $q->whereDate('fecha_movimiento', '>=', $desde))
            ->when($hasta !== null, fn ($q) => $q->whereDate('fecha_movimiento', '<=', $hasta));

        $movimientos = $consulta
            ->orderByDesc('fecha_movimiento')
            ->paginate(10)
            ->withQueryString();

        return view('movimientos.index', [
            'movimientos' => $movimientos,
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }

    public function create(): View
    {
        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('movimientos.create', compact('productos'));
    }

    public function store(GuardarMovimientoRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos) {
            $producto = Producto::lockForUpdate()
                ->findOrFail($datos['producto_id']);

            $this->aplicarMovimiento(
                $producto,
                $datos['tipo'],
                $datos['cantidad']
            );

            Movimiento::create([
                'producto_id' => $producto->id,
                'usuario_id' => $datos['usuario_id'],
                'tipo' => $datos['tipo'],
                'cantidad' => $datos['cantidad'],
                'estado' => 'activo',
                'observaciones' => $datos['observaciones'] ?? null,
                'fecha_movimiento' => $datos['fecha_movimiento'] ?? now(),
            ]);

            $this->programarAlertasStockBajo([$producto->id]);
        });

        return redirect()
            ->route('movimientos.index')
            ->with('exito', 'Movimiento registrado correctamente.');
    }

    public function show(Movimiento $movimiento): View
    {
        abort_unless(
            auth()->user()->rol === 'Administrador'
                || $movimiento->usuario_id == auth()->id(),
            403,
            'No cuenta con permisos para consultar este movimiento.'
        );

        Gate::authorize('view', $movimiento);

        $movimiento->load(['producto', 'usuario']);

        return view('movimientos.show', compact('movimiento'));
    }

    public function edit(Movimiento $movimiento): View
    {
        Gate::authorize('update', $movimiento);

        // Mostrar productos activos y el producto original,
        // incluso cuando este se encuentre archivado.
        $productos = Producto::query()
            ->where(function ($consulta) use ($movimiento) {
                $consulta->where('activo', true)
                    ->orWhere('id', $movimiento->producto_id);
            })
            ->orderBy('nombre')
            ->get();

        return view(
            'movimientos.edit',
            compact('movimiento', 'productos')
        );
    }

    public function update(
        ActualizarMovimientoRequest $request,
        Movimiento $movimiento
    ): RedirectResponse {
        Gate::authorize('update', $movimiento);

        $datos = $request->validated();

        DB::transaction(function () use ($datos, $movimiento) {
            if ($movimiento->estado === 'cancelado') {
                throw ValidationException::withMessages([
                    'estado' => 'No se puede modificar un movimiento cancelado.',
                ]);
            }

            $cambiaInventario =
                (int) $movimiento->producto_id !== (int) $datos['producto_id']
                || $movimiento->tipo !== $datos['tipo']
                || (int) $movimiento->cantidad !== (int) $datos['cantidad'];

            if ($cambiaInventario) {
                $productoAnterior = Producto::lockForUpdate()
                    ->findOrFail($movimiento->producto_id);

                $this->revertirMovimiento(
                    $productoAnterior,
                    $movimiento->tipo,
                    $movimiento->cantidad
                );

                $productoNuevo = Producto::lockForUpdate()
                    ->findOrFail($datos['producto_id']);

                $this->aplicarMovimiento(
                    $productoNuevo,
                    $datos['tipo'],
                    $datos['cantidad']
                );

                $this->programarAlertasStockBajo([
                    $productoAnterior->id,
                    $productoNuevo->id,
                ]);
            }

            // Editar fecha u observaciones sin recalcular existencias.
            $movimiento->update([
                'producto_id' => $datos['producto_id'],
                'tipo' => $datos['tipo'],
                'cantidad' => $datos['cantidad'],
                'observaciones' => $datos['observaciones'] ?? null,
                'fecha_movimiento' => $datos['fecha_movimiento'],
            ]);
        });

        return redirect()
            ->route('movimientos.index')
            ->with('exito', 'Movimiento actualizado correctamente.');
    }

    public function cancelar(Movimiento $movimiento): RedirectResponse
    {
        Gate::authorize('cancelar', $movimiento);

        DB::transaction(function () use ($movimiento) {
            if ($movimiento->estado === 'cancelado') {
                throw ValidationException::withMessages([
                    'estado' => 'El movimiento ya se encuentra cancelado.',
                ]);
            }

            $producto = Producto::lockForUpdate()
                ->findOrFail($movimiento->producto_id);

            $this->revertirMovimiento(
                $producto,
                $movimiento->tipo,
                $movimiento->cantidad
            );

            $movimiento->update([
                'estado' => 'cancelado',
            ]);

            $this->programarAlertasStockBajo([$producto->id]);
        });

        return redirect()
            ->route('movimientos.index')
            ->with('exito', 'Movimiento cancelado correctamente.');
    }

    private function aplicarMovimiento(
        Producto $producto,
        string $tipo,
        int $cantidad
    ): void {
        if ($tipo === 'entrada') {
            $producto->increment('stock_actual', $cantidad);
            return;
        }

        if ($tipo === 'salida') {
            if ($producto->stock_actual < $cantidad) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Existencia insuficiente del producto.',
                ]);
            }

            $producto->decrement('stock_actual', $cantidad);
        }
    }

    private function revertirMovimiento(
        Producto $producto,
        string $tipo,
        int $cantidad
    ): void {
        if ($tipo === 'entrada') {
            if ($producto->stock_actual < $cantidad) {
                throw ValidationException::withMessages([
                    'cantidad' => 'No es posible realizar la operación porque la existencia quedaría negativa.',
                ]);
            }

            $producto->decrement('stock_actual', $cantidad);
            return;
        }

        if ($tipo === 'salida') {
            $producto->increment('stock_actual', $cantidad);
        }
    }

    private function programarAlertasStockBajo(array $productoIds): void
    {
        $productoIds = array_unique($productoIds);

        $productos = Producto::query()
            ->whereIn('id', $productoIds)
            ->get();

        foreach ($productos as $producto) {
            if ($producto->stock_actual <= $producto->stock_minimo) {
                EnviarAlertaStockBajo::dispatch($producto->id)
                    ->afterCommit();
            }
        }
    }
}
