@extends('layouts.app')

@section('titulo', 'Catálogo')

@section('contenido')
<div class="flex flex-col gap-6">

    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="font-display text-2xl font-semibold mb-1">Catálogo</h1>
            <p class="text-sm text-muted">
                @if($esAdmin)
                    Elige qué productos aparecen en el catálogo. <span id="contador" class="font-medium text-ink">{{ $visibles }} de {{ $productos->count() }}</span> visibles.
                @else
                    {{ $productos->count() }} {{ $productos->count() === 1 ? 'producto disponible' : 'productos disponibles' }} en el catálogo.
                @endif
            </p>
        </div>
        <a href="{{ route('catalogo.descargar') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">
            ↓ Descargar catálogo (PDF)
        </a>
    </div>

    @if($errors->any())
        <x-alert tipo="error">{{ $errors->first() }}</x-alert>
    @endif

    @if($esAdmin)
        {{-- ADMIN: elegir productos visibles --}}
        <form method="POST" action="{{ route('catalogo.actualizar') }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            <div class="flex items-center gap-2 flex-wrap">
                <input type="search" id="buscar" placeholder="Buscar por nombre o código…"
                       class="flex-1 min-w-[220px] px-3 py-2 rounded-lg border border-line bg-white text-sm focus:outline-none focus:border-primary">
                <button type="button" id="todos"
                        class="px-3 py-2 rounded-lg text-sm border border-line bg-white hover:border-muted">Seleccionar todos</button>
                <button type="button" id="ninguno"
                        class="px-3 py-2 rounded-lg text-sm border border-line bg-white hover:border-muted">Quitar todos</button>
            </div>

            <div class="bg-white border border-line rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-medium text-muted uppercase bg-surface/30 border-b border-line">
                                <th class="py-3 px-4 w-12">Visible</th>
                                <th class="py-3 px-4">Producto</th>
                                <th class="py-3 px-4">Categoría</th>
                                <th class="py-3 px-4">Precio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line" id="filas">
                            @forelse($productos as $producto)
                                <tr class="fila hover:bg-surface/30 transition-colors"
                                    data-texto="{{ mb_strtolower($producto->nombre . ' ' . $producto->codigo) }}">
                                    <td class="py-3 px-4">
                                        <input type="checkbox" name="visibles[]" value="{{ $producto->id }}"
                                               class="casilla w-4 h-4 accent-[#C4753A]"
                                               aria-label="Mostrar {{ $producto->nombre }} en el catálogo"
                                               @checked(in_array($producto->id, old('visibles', $idsVisibles)))>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-3">
                                            @if($producto->imagen)
                                                <img src="{{ Str::startsWith($producto->imagen, 'http') ? $producto->imagen : Storage::disk('public')->url($producto->imagen) }}"
                                                     alt="" class="w-10 h-10 rounded-lg object-cover border border-line">
                                            @else
                                                <div class="w-10 h-10 rounded-lg bg-surface border border-line"></div>
                                            @endif
                                            <div>
                                                <div class="font-medium text-ink">{{ $producto->nombre }}</div>
                                                <div class="font-mono text-xs text-muted">{{ $producto->codigo }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-muted">{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</td>
                                    <td class="py-3 px-4">${{ number_format($producto->precio, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-10 text-center text-muted">Aún no hay productos activos para mostrar en el catálogo.</td>
                                </tr>
                            @endforelse
                            <tr id="sin-resultados" class="hidden">
                                <td colspan="4" class="py-10 text-center text-muted">No se encontraron resultados.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">
                    Guardar catálogo
                </button>
            </div>
        </form>

        <script>
            (function () {
                const casillas = () => document.querySelectorAll('.casilla');
                const contador = document.getElementById('contador');
                const total = {{ $productos->count() }};

                function actualizarContador() {
                    const marcadas = [...casillas()].filter(c => c.checked).length;
                    contador.textContent = marcadas + ' de ' + total;
                }

                document.getElementById('todos').addEventListener('click', () => {
                    // Solo las filas visibles por el buscador
                    document.querySelectorAll('.fila:not(.hidden) .casilla').forEach(c => c.checked = true);
                    actualizarContador();
                });
                document.getElementById('ninguno').addEventListener('click', () => {
                    document.querySelectorAll('.fila:not(.hidden) .casilla').forEach(c => c.checked = false);
                    actualizarContador();
                });
                casillas().forEach(c => c.addEventListener('change', actualizarContador));

                document.getElementById('buscar').addEventListener('input', (e) => {
                    const q = e.target.value.trim().toLowerCase();
                    let visibles = 0;
                    document.querySelectorAll('.fila').forEach(f => {
                        const coincide = f.dataset.texto.includes(q);
                        f.classList.toggle('hidden', !coincide);
                        if (coincide) visibles++;
                    });
                    document.getElementById('sin-resultados').classList.toggle('hidden', visibles > 0 || total === 0);
                });

                actualizarContador();
            })();
        </script>
    @else
        {{-- EMPLEADO: solo lectura --}}
        @if($productos->isEmpty())
            <div class="bg-white border border-line rounded-xl py-12 text-center text-muted">
                El catálogo aún no tiene productos visibles.
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($productos as $producto)
                    <div class="bg-white border border-line rounded-xl overflow-hidden">
                        @if($producto->imagen)
                            <img src="{{ Str::startsWith($producto->imagen, 'http') ? $producto->imagen : Storage::disk('public')->url($producto->imagen) }}"
                                 alt="{{ $producto->nombre }}" class="w-full h-40 object-cover">
                        @else
                            <div class="w-full h-40 bg-surface"></div>
                        @endif
                        <div class="p-4">
                            <div class="text-xs text-muted">{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</div>
                            <div class="font-medium text-ink mt-0.5">{{ $producto->nombre }}</div>
                            <div class="font-mono text-xs text-muted">{{ $producto->codigo }}</div>
                            <div class="mt-2 font-semibold">${{ number_format($producto->precio, 2) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection
