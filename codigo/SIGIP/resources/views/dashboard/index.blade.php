@extends('layouts.app')

@section('titulo', 'Dashboard')

@section('contenido')
@php
    /*
     * Los datos vienen de DashboardController (consultas reales a la base de datos).
     * movimientosPorMes:       [['mes','entradas','salidas'], ...]
     * distribucionCategorias:  [['nombre','valor'], ...]
     * movimientosRecientes:    [['tipo','producto','cantidad','fecha','usuario'], ...]
     * alertasStock:            [['codigo','nombre','categoria','stock','minimo'], ...]
     */
    $productosActivos       = $productosActivos       ?? 0;
    $sinStock               = $sinStock               ?? 0;
    $stockBajo              = $stockBajo              ?? 0;
    $entregasPendientes     = $entregasPendientes     ?? 0;
    $entregasCompletadas    = $entregasCompletadas    ?? 0;
    $movimientosMes         = $movimientosMes         ?? 0;
    $entradasMes            = $entradasMes            ?? 0;
    $salidasMes             = $salidasMes             ?? 0;
    $movimientosPorMes      = $movimientosPorMes      ?? [];
    $distribucionCategorias = $distribucionCategorias ?? [];
    $movimientosRecientes   = $movimientosRecientes   ?? [];
    $alertasStock           = $alertasStock           ?? [];

    // RF-33: estadísticas que el administrador eligió ver (por omisión, todas)
    $estadisticasDisponibles   = $estadisticasDisponibles   ?? [];
    $estadisticasSeleccionadas = $estadisticasSeleccionadas ?? array_keys($estadisticasDisponibles);
    $ver = fn (string $clave) => in_array($clave, $estadisticasSeleccionadas, true);

    $totalAlertas = $stockBajo + $sinStock;
    $mesLargo = now()->locale('es')->isoFormat('MMMM YYYY');
    $mesCorto = ucfirst(rtrim(now()->locale('es')->isoFormat('MMM'), '.'));

    $kpis = [
        ['clave' => 'kpi_productos',    'etiqueta' => 'Productos activos',    'valor' => $productosActivos,    'detalle' => $sinStock . ' sin stock',                              'color' => 'text-ink'],
        ['clave' => 'kpi_stock_bajo',   'etiqueta' => 'Stock bajo',           'valor' => $totalAlertas,        'detalle' => 'requieren reabastecimiento',                          'color' => 'text-danger'],
        ['clave' => 'kpi_entregas',     'etiqueta' => 'Entregas pendientes',  'valor' => $entregasPendientes,  'detalle' => $entregasCompletadas . ' completadas',                 'color' => 'text-warning'],
        ['clave' => 'kpi_movimientos', 'etiqueta' => 'Movimientos (' . $mesCorto . ')', 'valor' => $movimientosMes, 'detalle' => $entradasMes . ' entradas · ' . $salidasMes . ' salidas', 'color' => 'text-primary'],
    ];

    $kpis = array_values(array_filter($kpis, fn ($k) => $ver($k['clave'])));

    // Gráfica de barras
    $maxBarra = max(1, collect($movimientosPorMes)->flatMap(fn ($m) => [$m['entradas'], $m['salidas']])->max());

    // Gráfica de dona (conic-gradient)
    $paleta = ['#C4753A', '#1C2B2B', '#D4860F', '#3A6AC4', '#3A8A5C', '#8A7F75'];
    $totalCategorias = max(1, collect($distribucionCategorias)->sum('valor'));
    $totalProductosDona = collect($distribucionCategorias)->sum('valor');
    $acumulado = 0;
    $segmentos = [];
    foreach ($distribucionCategorias as $i => $c) {
        $inicio = round($acumulado, 2);
        $acumulado += $c['valor'] / $totalCategorias * 100;
        $segmentos[] = $paleta[$i % count($paleta)] . ' ' . $inicio . '% ' . round($acumulado, 2) . '%';
    }
    $gradiente = $segmentos ? 'conic-gradient(' . implode(', ', $segmentos) . ')' : 'conic-gradient(#E5DDD5 0% 100%)';
@endphp

<div class="flex flex-col gap-6">
@if(!($esAdmin ?? auth()->user()->rol === 'Administrador'))
    <div><h1 class="font-display text-2xl font-semibold mb-1">Mi resumen</h1>
    <p class="text-sm text-muted">Información de sus actividades y del inventario disponible.</p></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['Productos disponibles', $productosActivos ?? 0],
            ['Productos sin stock', $sinStock ?? 0],
            ['Productos con stock bajo', $stockBajo ?? 0],
            ['Mis entregas pendientes', $entregasPendientes ?? 0],
        ] as $dato)
            <div class="bg-white border border-line rounded-xl p-5">
                <div class="text-xs font-medium uppercase tracking-wider text-muted">{{ $dato[0] }}</div>
                <div class="font-display text-3xl font-semibold mt-2">{{ $dato[1] }}</div>
            </div>
        @endforeach
    </div>
    <div class="bg-white border border-line rounded-xl p-5">
        <div class="flex items-center justify-between mb-3"><div class="font-semibold text-sm">Mis entregas recientes</div>
        <a href="{{ route('entregas.index') }}" class="text-xs text-info hover:underline">Ver mis entregas</a></div>
        @forelse(($misEntregasRecientes ?? collect()) as $entrega)
            <div class="flex items-center justify-between py-2 border-b border-line last:border-0">
                <div><div class="text-sm font-medium">{{ $entrega->cliente }}</div>
                <div class="text-xs text-muted">{{ $entrega->destino }} · {{ $entrega->fecha_entrega?->format('d/m/Y') }}</div></div>
                <span class="text-xs text-muted">{{ ucfirst($entrega->estado) }}</span>
            </div>
        @empty
            <p class="text-sm text-muted py-3">Todavía no tiene entregas registradas.</p>
        @endforelse
    </div>
@else


    <div>
        <h1 class="font-display text-2xl font-semibold mb-1">Dashboard</h1>
        <p class="text-sm text-muted">Resumen general del sistema — {{ $mesLargo }}</p>
    </div>

    {{-- Personalizar estadísticas (RF-33) --}}
    <details class="bg-white border border-line rounded-xl" @if($errors->has('estadisticas') || $errors->has('estadisticas.*')) open @endif>
        <summary class="cursor-pointer select-none px-5 py-3 text-sm font-medium flex items-center justify-between">
            <span>Personalizar estadísticas</span>
            <span class="text-xs text-muted">{{ count($estadisticasSeleccionadas) }} de {{ count($estadisticasDisponibles) }} visibles</span>
        </summary>

        <form method="POST" action="{{ route('dashboard.estadisticas') }}" class="px-5 pb-5 pt-1 flex flex-col gap-4">
            @csrf
            @method('PUT')

            <p class="text-xs text-muted">Elija qué estadísticas desea ver en su dashboard. Su selección se guarda para sus próximas visitas.</p>

            @if($errors->has('estadisticas') || $errors->has('estadisticas.*'))
                <div class="bg-danger/10 border border-danger/30 text-danger px-4 py-3 rounded-lg text-sm">
                    {{ $errors->first('estadisticas') ?: $errors->first('estadisticas.*') }}
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                @foreach($estadisticasDisponibles as $clave => $etiqueta)
                    <label class="flex items-center gap-2 text-sm border border-line rounded-lg px-3 py-2 cursor-pointer hover:border-muted">
                        <input type="checkbox" name="estadisticas[]" value="{{ $clave }}"
                               @checked(is_array(old('estadisticas')) ? in_array($clave, old('estadisticas'), true) : $ver($clave))>
                        <span>{{ $etiqueta }}</span>
                    </label>
                @endforeach
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">
                    Guardar selección
                </button>
                <button type="submit" name="restablecer" value="1"
                        class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:border-muted transition-colors">
                    Mostrar todas
                </button>
            </div>
        </form>
    </details>

    {{-- KPIs --}}
    @if(count($kpis) > 0)
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($kpis as $kpi)
            <div class="bg-white border border-line rounded-xl p-5 flex flex-col gap-1">
                <div class="text-xs font-medium uppercase tracking-wider text-muted">{{ $kpi['etiqueta'] }}</div>
                <div class="font-display text-3xl font-semibold mt-1 {{ $kpi['color'] }}">{{ $kpi['valor'] }}</div>
                <div class="text-xs text-muted">{{ $kpi['detalle'] }}</div>
            </div>
        @endforeach
    </div>
    @endif

    {{-- Gráficas --}}
    @if($ver('grafica_movimientos') || $ver('grafica_categorias'))
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">

        {{-- Barras --}}
        @if($ver('grafica_movimientos'))
        <div class="{{ $ver('grafica_categorias') ? 'lg:col-span-3' : 'lg:col-span-5' }} bg-white border border-line rounded-xl p-5">
            <div class="mb-4">
                <div class="font-semibold text-sm">Movimientos por mes</div>
                <div class="text-xs text-muted">Entradas vs. salidas — últimos 6 meses</div>
            </div>

            <div class="relative h-[200px]">
                @foreach([0, 25, 50, 75, 100] as $linea)
                    <div class="absolute left-0 right-0 border-t border-line/70" style="bottom: {{ $linea }}%"></div>
                @endforeach

                <div class="relative grid h-full" style="grid-template-columns: repeat({{ count($movimientosPorMes) }}, minmax(0, 1fr));">
                    @foreach($movimientosPorMes as $m)
                        <div class="flex items-end justify-center gap-1">
                            <div class="w-4 sm:w-6 bg-success rounded-t"
                                 style="height: {{ round($m['entradas'] / $maxBarra * 100) }}%"
                                 title="Entradas: {{ $m['entradas'] }}"></div>
                            <div class="w-4 sm:w-6 bg-primary rounded-t"
                                 style="height: {{ round($m['salidas'] / $maxBarra * 100) }}%"
                                 title="Salidas: {{ $m['salidas'] }}"></div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid mt-2" style="grid-template-columns: repeat({{ count($movimientosPorMes) }}, minmax(0, 1fr));">
                @foreach($movimientosPorMes as $m)
                    <div class="text-center text-[11px] text-muted">{{ $m['mes'] }}</div>
                @endforeach
            </div>

            <div class="flex gap-4 mt-3">
                <div class="flex items-center gap-1.5">
                    <div class="w-2.5 h-2.5 rounded-sm bg-success"></div>
                    <span class="text-xs text-muted">Entradas</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div class="w-2.5 h-2.5 rounded-sm bg-primary"></div>
                    <span class="text-xs text-muted">Salidas</span>
                </div>
            </div>
        </div>

        @endif

        {{-- Dona --}}
        @if($ver('grafica_categorias'))
        <div class="{{ $ver('grafica_movimientos') ? 'lg:col-span-2' : 'lg:col-span-5' }} bg-white border border-line rounded-xl p-5">
            <div class="mb-4">
                <div class="font-semibold text-sm">Productos por categoría</div>
                <div class="text-xs text-muted">Distribución del catálogo</div>
            </div>

            <div class="relative w-40 h-40 mx-auto rounded-full" style="background: {{ $gradiente }}">
                <div class="absolute inset-[26px] rounded-full bg-white flex flex-col items-center justify-center">
                    <span class="font-display text-2xl font-semibold leading-none">{{ $totalProductosDona }}</span>
                    <span class="text-[10px] text-muted mt-1">productos</span>
                </div>
            </div>

            <div class="space-y-1.5 mt-4">
                @if(empty($distribucionCategorias))
                    <div class="text-sm text-center py-2 text-muted">Aún no hay productos registrados</div>
                @endif
                @foreach($distribucionCategorias as $i => $c)
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-2 h-2 rounded-full" style="background: {{ $paleta[$i % count($paleta)] }}"></div>
                            <span class="text-xs text-muted">{{ $c['nombre'] }}</span>
                        </div>
                        <span class="font-mono text-xs font-medium">{{ $c['valor'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- Tablas inferiores --}}
    @if($ver('movimientos_recientes') || $ver('alertas_stock'))
    <div class="grid grid-cols-1 {{ $ver('movimientos_recientes') && $ver('alertas_stock') ? 'lg:grid-cols-2' : '' }} gap-4">

        {{-- Movimientos recientes --}}
        @if($ver('movimientos_recientes'))
        <div class="bg-white border border-line rounded-xl p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="font-semibold text-sm">Movimientos recientes</div>
                <a href="{{ route('movimientos.index') }}" class="text-xs font-medium text-info hover:underline">Ver todos</a>
            </div>

            <div>
                @forelse($movimientosRecientes as $m)
                    <div class="flex items-center justify-between py-2.5 border-b border-line last:border-b-0">
                        <div class="flex items-center gap-3">
                            <div @class([
                                'w-7 h-7 rounded-md flex items-center justify-center text-xs font-bold',
                                'bg-success/10 text-success' => $m['tipo'] === 'entrada',
                                'bg-primary/10 text-primary' => $m['tipo'] !== 'entrada',
                            ])>{{ $m['tipo'] === 'entrada' ? '↓' : '↑' }}</div>
                            <div>
                                <div class="text-xs font-medium">{{ $m['producto'] }}</div>
                                <div class="text-xs text-muted">{{ $m['fecha'] }} · {{ $m['usuario'] }}</div>
                            </div>
                        </div>
                        <div @class([
                            'font-mono text-sm font-semibold',
                            'text-success' => $m['tipo'] === 'entrada',
                            'text-primary' => $m['tipo'] !== 'entrada',
                        ])>{{ $m['tipo'] === 'entrada' ? '+' : '-' }}{{ $m['cantidad'] }}</div>
                    </div>
                @empty
                    <div class="text-sm text-center py-4 text-muted">Sin movimientos registrados</div>
                @endforelse
            </div>
        </div>

        @endif

        {{-- Alertas de stock --}}
        @if($ver('alertas_stock'))
        <div class="bg-white border border-line rounded-xl p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="font-semibold text-sm">Alertas de stock</div>
                @if($totalAlertas > 0)
                    <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-danger/10 text-danger">{{ $totalAlertas }} alertas</span>
                @endif
            </div>

            <div>
                @forelse($alertasStock as $p)
                    <div class="flex items-center justify-between py-2.5 border-b border-line last:border-b-0">
                        <div>
                            <div class="text-xs font-medium">{{ $p['nombre'] }}</div>
                            <div class="text-xs text-muted">{{ $p['codigo'] }} · {{ $p['categoria'] }}</div>
                        </div>
                        <div class="text-right">
                            <div @class([
                                'font-mono text-sm font-semibold',
                                'text-danger' => $p['stock'] === 0,
                                'text-warning' => $p['stock'] !== 0,
                            ])>{{ $p['stock'] === 0 ? 'Sin stock' : $p['stock'] . ' uds.' }}</div>
                            <div class="text-xs text-muted">mín: {{ $p['minimo'] }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-center py-4 text-muted">Sin alertas de stock</div>
                @endforelse
            </div>
        </div>
        @endif
    </div>
    @endif
@endif
</div>
@endsection