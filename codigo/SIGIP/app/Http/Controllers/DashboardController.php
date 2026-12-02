<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $usuario = $request->user();

        return $usuario->rol === 'Administrador'
            ? $this->vistaAdministrador()
            : $this->vistaEmpleado($usuario->usuario_id);
    }

    /**
     * Dashboard del administrador: todo el sistema, con datos reales.
     */
    private function vistaAdministrador(): View
    {
        $productosActivos = Producto::where('activo', true)->count();
        $sinStock = Producto::where('activo', true)->where('stock_actual', 0)->count();
        $stockBajo = $this->consultaStockBajo()->count();

        // Movimientos del mes en curso (los cancelados no cuentan)
        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();

        $delMes = Movimiento::where('estado', 'activo')
            ->whereBetween('fecha_movimiento', [$inicioMes, $finMes])
            ->selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $entradasMes = (int) ($delMes['entrada'] ?? 0);
        $salidasMes = (int) ($delMes['salida'] ?? 0);

        return view('dashboard.index', [
            'esAdmin' => true,
            'productosActivos' => $productosActivos,
            'sinStock' => $sinStock,
            'stockBajo' => $stockBajo,
            'entregasPendientes' => Entrega::where('estado', 'pendiente')->count(),
            'entregasCompletadas' => Entrega::where('estado', 'completado')->count(),
            'movimientosMes' => $entradasMes + $salidasMes,
            'entradasMes' => $entradasMes,
            'salidasMes' => $salidasMes,
            'movimientosPorMes' => $this->movimientosUltimosMeses(6),
            'distribucionCategorias' => $this->productosPorCategoria(),
            'movimientosRecientes' => $this->movimientosRecientes(),
            'alertasStock' => $this->alertasStock(),
        ]);
    }

    /**
     * Dashboard del empleado: inventario general + sus propias entregas.
     */
    private function vistaEmpleado(int $usuarioId): View
    {
        return view('dashboard.index', [
            'esAdmin' => false,
            'productosActivos' => Producto::where('activo', true)->count(),
            'sinStock' => Producto::where('activo', true)->where('stock_actual', 0)->count(),
            'stockBajo' => $this->consultaStockBajo()->count(),
            'entregasPendientes' => Entrega::where('usuario_id', $usuarioId)->where('estado', 'pendiente')->count(),
            'misEntregasRecientes' => Entrega::where('usuario_id', $usuarioId)
                ->latest('fecha_entrega')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Productos activos con stock > 0 pero igual o por debajo del mínimo.
     * (Los de stock 0 se cuentan aparte como "sin stock".)
     */
    private function consultaStockBajo()
    {
        return Producto::where('activo', true)
            ->where('stock_actual', '>', 0)
            ->whereColumn('stock_actual', '<=', 'stock_minimo');
    }

    /**
     * Entradas y salidas (número de movimientos activos) de los últimos $meses meses,
     * incluyendo el actual. Los meses sin movimientos salen en 0.
     */
    private function movimientosUltimosMeses(int $meses): array
    {
        $inicio = now()->startOfMonth()->subMonths($meses - 1);

        $agrupados = Movimiento::where('estado', 'activo')
            ->where('fecha_movimiento', '>=', $inicio)
            ->get(['tipo', 'fecha_movimiento'])
            ->groupBy(fn ($m) => $m->fecha_movimiento->format('Y-m'));

        $resultado = [];

        for ($i = 0; $i < $meses; $i++) {
            $mes = $inicio->copy()->addMonths($i);
            $registros = $agrupados->get($mes->format('Y-m'), collect());

            $resultado[] = [
                'mes' => ucfirst(rtrim($mes->copy()->locale('es')->isoFormat('MMM'), '.')),
                'entradas' => $registros->where('tipo', 'entrada')->count(),
                'salidas' => $registros->where('tipo', 'salida')->count(),
            ];
        }

        return $resultado;
    }

    /**
     * Productos activos agrupados por categoría (de mayor a menor).
     */
    private function productosPorCategoria(): array
    {
        return Producto::where('activo', true)
            ->with('categoria:id,nombre')
            ->get(['id', 'categoria_id'])
            ->groupBy(fn ($p) => $p->categoria?->nombre ?? 'Sin categoría')
            ->map(fn ($grupo, $nombre) => ['nombre' => $nombre, 'valor' => $grupo->count()])
            ->sortByDesc('valor')
            ->values()
            ->all();
    }

    /**
     * Últimos 5 movimientos activos.
     */
    private function movimientosRecientes(): array
    {
        return Movimiento::with(['producto:id,nombre', 'usuario:usuario_id,nombre'])
            ->where('estado', 'activo')
            ->latest('fecha_movimiento')
            ->limit(5)
            ->get()
            ->map(fn ($m) => [
                'tipo' => $m->tipo,
                'producto' => $m->producto?->nombre ?? 'Producto eliminado',
                'cantidad' => $m->cantidad,
                'fecha' => $m->fecha_movimiento?->format('d/m/Y'),
                'usuario' => $m->usuario?->nombre ?? 'Usuario eliminado',
            ])
            ->all();
    }

    /**
     * Los 5 productos activos más críticos (sin stock primero, luego los de menor stock).
     */
    private function alertasStock(): array
    {
        return Producto::with('categoria:id,nombre')
            ->where('activo', true)
            ->whereColumn('stock_actual', '<=', 'stock_minimo')
            ->orderBy('stock_actual')
            ->orderBy('nombre')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'categoria' => $p->categoria?->nombre ?? 'Sin categoría',
                'stock' => $p->stock_actual,
                'minimo' => $p->stock_minimo,
            ])
            ->all();
    }
}
