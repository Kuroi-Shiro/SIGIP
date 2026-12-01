<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Http\Requests\ActualizarMovimientoRequest;
use App\Http\Requests\GuardarMovimientoRequest;

class MovimientoController extends Controller
{
    public function index(): View
    {
        $consulta = Movimiento::with(['producto', 'usuario']);
        if (auth()->user()->rol !== 'Administrador') $consulta->where('usuario_id', auth()->id());
        $movimientos = $consulta->orderByDesc('fecha_movimiento')->paginate(10);

        return view('movimientos.index', compact('movimientos'));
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
        });

        return redirect()
            ->route('movimientos.index')
            ->with('exito', 'Movimiento registrado correctamente.');
    }



    public function show(Movimiento $movimiento): View
    {
        abort_unless(auth()->user()->rol === 'Administrador' || $movimiento->usuario_id == auth()->id(), 403);
        $movimiento->load(['producto', 'usuario']);

        return view('movimientos.show', compact('movimiento'));
    }



    public function edit(Movimiento $movimiento): View
    {
        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'movimientos.edit',
            compact('movimiento', 'productos')
        );
    }



    public function update( ActualizarMovimientoRequest $request, Movimiento $movimiento): RedirectResponse 
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos, $movimiento) {
            if ($movimiento->estado === 'cancelado') {
                throw ValidationException::withMessages([
                    'estado' => 'No se puede modificar un movimiento cancelado.',
                ]);
            }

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

            $movimiento->update([
                'producto_id' => $productoNuevo->id,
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
}