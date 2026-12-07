@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
@php
    $badgesRol = [
        'Administrador' => 'bg-primary/15 text-primary',
        'Empleado'      => 'bg-info/10 text-info',
    ];
@endphp
<div class="flex flex-col gap-6">
    <div class="flex items-start justify-between">
        <div>
            <h1 class="font-display text-2xl font-semibold mb-1">Usuarios</h1>
            <p class="text-sm text-muted">
@if($hayFiltros)
                    {{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'resultado' : 'resultados' }}
                @else
                    {{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario registrado' : 'usuarios registrados' }}
                @endif
            </p>
        </div>
        <a href="{{ route('usuarios.create') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">
            + Nuevo usuario
        </a>
    </div>

        <x-filtros placeholder="Nombre o correo…">
        <x-filtro-select name="rol" label="Rol" todas="Todos" :opciones="['Administrador' => 'Administrador', 'Empleado' => 'Empleado']" />
        <x-filtro-select name="estado" label="Estado" todas="Todos" :opciones="['activo' => 'Activo', 'archivado' => 'Archivado']" />
    </x-filtros>

    <div class="bg-white border border-line rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-medium text-muted uppercase bg-surface/30 border-b border-line">
                        <th class="py-3 px-4">Usuario</th>
                        <th class="py-3 px-4">Correo</th>
                        <th class="py-3 px-4">Rol</th>
                        <th class="py-3 px-4">Movimientos</th>
                        <th class="py-3 px-4">Entregas</th>
                        <th class="py-3 px-4">Estado</th>
                        <th class="py-3 px-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($usuarios as $usuario)
                        @php
                            $esPropio = auth()->id() === $usuario->usuario_id;
                            $iniciales = collect(explode(' ', $usuario->nombre))
                                ->filter()
                                ->take(2)
                                ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))
                                ->implode('');
                        @endphp
                        <tr @class(['hover:bg-surface/30 transition-colors', 'opacity-60' => !$usuario->activo])>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-sidebar text-white text-xs font-bold flex items-center justify-center flex-shrink-0">{{ $iniciales }}</div>
                                    <a href="{{ route('usuarios.show', $usuario) }}" class="font-medium text-ink hover:text-primary transition-colors">
                                        {{ $usuario->nombre }}
                                    </a>
                                    @if($esPropio)
                                        <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-surface text-muted">Tú</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 text-muted">{{ $usuario->email }}</td>
                            <td class="py-3 px-4">
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $badgesRol[$usuario->rol] ?? 'bg-muted/15 text-muted' }}">
                                    {{ $usuario->rol }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-xs">{{ $usuario->movimientos_count }}</td>
                            <td class="py-3 px-4 font-mono text-xs">{{ $usuario->entregas_count }}</td>
                            <td class="py-3 px-4">
                                @if($usuario->activo)
                                    <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-success/10 text-success">Activo</span>
                                @else
                                    <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-muted/15 text-muted">Archivado</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right flex justify-end gap-3 font-medium text-xs">
                                <a href="{{ route('usuarios.show', $usuario) }}" class="text-info hover:underline">Ver</a>
                                <a href="{{ route('usuarios.edit', $usuario) }}" class="text-primary hover:underline">Editar</a>
                                @if($usuario->activo && !$esPropio)
                                    <form action="{{ route('usuarios.archivar', $usuario) }}" method="POST" class="inline"
                                          onsubmit="return confirm('¿Archivar este usuario?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-muted hover:text-ink hover:underline">Archivar</button>
                                    </form>
                                @elseif(!$usuario->activo)
                                    <form action="{{ route('usuarios.restaurar', $usuario) }}" method="POST" class="inline"
                                          onsubmit="return confirm('¿Restaurar este usuario?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-success hover:underline">Restaurar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-sm text-center text-muted">
                                @if($hayFiltros)
                                    No se encontraron resultados. <a href="{{ url()->current() }}" class="text-primary hover:underline">Limpiar filtros</a>
                                @else
                                    No hay usuarios registrados.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($usuarios->hasPages())
            <div class="p-4 border-t border-line">
                {{ $usuarios->links() }}
            </div>
        @endif
    </div>
</div>
@endsection