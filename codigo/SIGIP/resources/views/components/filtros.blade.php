@props(['placeholder' => 'Buscar…'])

@php
    $hayFiltros = collect(request()->query())
        ->except('page')
        ->filter(fn ($v) => is_string($v) && trim($v) !== '')
        ->isNotEmpty();
@endphp

<form method="GET" action="{{ url()->current() }}"
      class="bg-white border border-line rounded-xl p-3 flex flex-wrap items-end gap-3">
    <div class="flex-1 min-w-[220px]">
        <label for="buscar" class="block text-xs font-medium text-muted mb-1">Buscar</label>
        <input type="search" id="buscar" name="buscar" value="{{ is_string(request('buscar')) ? request('buscar') : '' }}" maxlength="100"
               placeholder="{{ $placeholder }}"
               class="w-full px-3 py-2 rounded-lg border border-line bg-white text-sm focus:outline-none focus:border-primary">
    </div>

    {{ $slot }}

    <div class="flex gap-2">
        <button type="submit"
                class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">
            Filtrar
        </button>
        @if($hayFiltros)
            <a href="{{ url()->current() }}"
               class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:border-muted transition-colors">
                Limpiar
            </a>
        @endif
    </div>
</form>
