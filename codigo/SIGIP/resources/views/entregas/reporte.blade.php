@extends('layouts.app')

@section('titulo', 'Reporte de entregas')

@section('contenido')
@php
    $badges = [
        'pendiente'  => 'bg-info/10 text-info',
        'completado' => 'bg-success/10 text-success',
        'cancelado'  => 'bg-muted/15 text-muted',
    ];

    // Filtros activos (texto/lista/fecha) para pasarlos tal cual al botón de descarga
    $filtrosActivos = collect(request()->query())
        ->except(['page', 'ids', 'seleccion'])
        ->filter(fn ($v) => is_string($v) && trim($v) !== '');
@endphp
<div class="flex flex-col gap-6">

    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="font-display text-2xl font-semibold mb-1">Reporte de entregas</h1>
            <p class="text-sm text-muted">
                @if($esAdmin)
                    Todas las entregas del sistema; use los filtros o marque una o varias para el PDF.
                @else
                    Sus entregas; use los filtros o marque una o varias para el PDF.
                @endif
            </p>
        </div>
        <a href="{{ route('entregas.index') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:bg-white transition-colors">← Volver a entregas</a>
    </div>

    <x-filtros placeholder="Cliente, destino, teléfono o n.º de entrega…">
        <x-filtro-select name="estado" label="Estado" todas="Todos" :opciones="['pendiente' => 'Pendiente', 'completado' => 'Completado', 'cancelado' => 'Cancelado']" />
        @if($esAdmin)
            <x-filtro-select name="usuario_id" label="Responsable" todas="Todos" :opciones="$responsables" />
        @endif
        <x-filtro-fecha name="desde" label="Desde" />
        <x-filtro-fecha name="hasta" label="Hasta" />
    </x-filtros>

    {{-- Resumen --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white border border-line rounded-xl p-4">
            <div class="text-xs text-muted">Entregas</div>
            <div class="font-display text-2xl font-semibold">{{ $resumen['entregas'] }}</div>
        </div>
        <div class="bg-white border border-line rounded-xl p-4">
            <div class="text-xs text-muted">Unidades</div>
            <div class="font-display text-2xl font-semibold">{{ $resumen['unidades'] }}</div>
        </div>
        <div class="bg-white border border-line rounded-xl p-4">
            <div class="text-xs text-muted">Pendientes</div>
            <div class="font-display text-2xl font-semibold text-info">{{ $resumen['pendiente'] }}</div>
        </div>
        <div class="bg-white border border-line rounded-xl p-4">
            <div class="text-xs text-muted">Completadas</div>
            <div class="font-display text-2xl font-semibold text-success">{{ $resumen['completado'] }}</div>
        </div>
        <div class="bg-white border border-line rounded-xl p-4">
            <div class="text-xs text-muted">Canceladas</div>
            <div class="font-display text-2xl font-semibold text-muted">{{ $resumen['cancelado'] }}</div>
        </div>
    </div>

    @if($truncado)
        <x-alert tipo="advertencia">
            Se muestran solo las primeras {{ $limite }} entregas. Use los filtros para acotar el reporte.
        </x-alert>
    @endif

    @if($entregas->isEmpty())
        <div class="bg-white border border-line rounded-xl py-12 text-center text-muted text-sm">
            @if($hayFiltros)
                No se encontraron resultados. <a href="{{ route('entregas.reporte') }}" class="text-primary hover:underline">Limpiar filtros</a>
            @else
                No hay entregas registradas.
            @endif
        </div>
    @else
        {{-- Descarga: respeta los filtros y, si marca entregas, solo esas --}}
        <form method="GET" action="{{ route('entregas.reporte.pdf') }}" class="flex flex-col gap-4">
            <input type="hidden" name="seleccion" value="1">
            @foreach($filtrosActivos as $campo => $valor)
                <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
            @endforeach

            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2 text-sm">
                    <button type="button" id="marcar-todas"
                            class="px-3 py-1.5 rounded-lg border border-line bg-white hover:border-muted">Marcar todas</button>
                    <button type="button" id="quitar-todas"
                            class="px-3 py-1.5 rounded-lg border border-line bg-white hover:border-muted">Quitar todas</button>
                    <span class="text-muted"><span id="contador-marcadas">{{ $entregas->count() }}</span> de {{ $entregas->count() }} seleccionadas</span>
                </div>
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">
                    ↓ Descargar reporte (PDF)
                </button>
            </div>

            <div class="flex flex-col gap-4">
                @foreach($entregas as $entrega)
                    <article class="bg-white border border-line rounded-xl p-5">
                        <div class="flex items-start justify-between gap-3 flex-wrap mb-3">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" name="ids[]" value="{{ $entrega->id }}" checked
                                       class="casilla mt-1 w-4 h-4 accent-[#C4753A]"
                                       aria-label="Incluir la entrega #{{ $entrega->id }} en el PDF">
                                <div>
                                    <div class="font-semibold">
                                        Entrega #{{ $entrega->id }} · {{ $entrega->cliente }}
                                    </div>
                                    <div class="text-xs text-muted">
                                        {{ $entrega->destino }}
                                        @if($entrega->telefono_cliente) · {{ $entrega->telefono_cliente }} @endif
                                    </div>
                                </div>
                            </label>
                            <div class="flex items-center gap-3">
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $badges[$entrega->estado] ?? $badges['cancelado'] }}">
                                    {{ ucfirst($entrega->estado) }}
                                </span>
                                <a href="{{ route('entregas.show', $entrega) }}" class="text-info text-xs font-medium hover:underline">Ver</a>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 text-xs mb-3">
                            <div><span class="text-muted">Fecha:</span> {{ $entrega->fecha_entrega?->format('d/m/Y') ?? 'Sin fecha' }}</div>
                            <div><span class="text-muted">Responsable:</span> {{ $entrega->usuario?->nombre ?? 'Sin usuario' }}</div>
                            <div><span class="text-muted">Unidades:</span> {{ $entrega->productos->sum('pivot.cantidad') }}</div>
                        </div>

                        @if($entrega->observaciones)
                            <p class="text-xs text-muted mb-3">Obs.: {{ $entrega->observaciones }}</p>
                        @endif

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs font-medium text-muted uppercase border-b border-line">
                                        <th class="py-2 pr-4">Código</th>
                                        <th class="py-2 pr-4">Producto</th>
                                        <th class="py-2 text-right">Cantidad</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @forelse($entrega->productos as $producto)
                                        <tr>
                                            <td class="py-2 pr-4 font-mono text-xs text-muted">{{ $producto->codigo }}</td>
                                            <td class="py-2 pr-4">{{ $producto->nombre }}</td>
                                            <td class="py-2 text-right font-mono text-xs">{{ $producto->pivot->cantidad }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="py-3 text-center text-xs text-muted">Sin productos.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>
                @endforeach
            </div>
        </form>

        <script>
            (function () {
                const casillas = () => document.querySelectorAll('.casilla');
                const contador = document.getElementById('contador-marcadas');
                const actualizar = () => contador.textContent = [...casillas()].filter(c => c.checked).length;

                document.getElementById('marcar-todas').addEventListener('click', () => { casillas().forEach(c => c.checked = true); actualizar(); });
                document.getElementById('quitar-todas').addEventListener('click', () => { casillas().forEach(c => c.checked = false); actualizar(); });
                casillas().forEach(c => c.addEventListener('change', actualizar));
            })();
        </script>
    @endif
</div>
@endsection
