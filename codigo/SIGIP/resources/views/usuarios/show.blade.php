@extends('layouts.app')

@section('titulo', 'Detalle usuario')

@section('contenido')
@php
    $badgesRol = [
        'Administrador' => 'bg-primary/15 text-primary',
        'Empleado'      => 'bg-info/10 text-info',
    ];
    $esPropio = auth()->user()->is($usuario);
    $tieneHistorial = $usuario->movimientos_count > 0 || $usuario->entregas_count > 0;
@endphp
<div class="flex flex-col gap-6">

    <div class="flex items-start justify-between">
        <div>
            <h1 class="font-display text-2xl font-semibold mb-1">{{ $usuario->nombre }}</h1>
            <p class="text-sm text-muted">{{ $usuario->email }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('usuarios.index') }}"
               class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:bg-white transition-colors">← Volver</a>
            <a href="{{ route('usuarios.edit', $usuario) }}"
               class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-sidebar hover:bg-primary transition-colors">Editar</a>

            @if($usuario->activo && !$esPropio)
                <form action="{{ route('usuarios.archivar', $usuario) }}" method="POST"
                      onsubmit="return confirm('¿Archivar este usuario?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:bg-white transition-colors">Archivar</button>
                </form>
            @elseif(!$usuario->activo)
                <form action="{{ route('usuarios.restaurar', $usuario) }}" method="POST"
                      onsubmit="return confirm('¿Restaurar este usuario?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:border-success hover:text-success transition-colors">Restaurar</button>
                </form>
            @endif

            @if(!$esPropio && !$tieneHistorial)
                <form action="{{ route('usuarios.destroy', $usuario) }}" method="POST"
                      onsubmit="return confirm('¿Eliminar este usuario permanentemente? Se revocará su acceso y esta acción no se puede deshacer.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium border border-line text-muted hover:border-danger hover:text-danger transition-colors">Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    @if($esPropio)
        <p class="text-sm text-muted">No puedes eliminar ni archivar tu propia cuenta.</p>
    @elseif($tieneHistorial)
        <p class="text-sm text-muted">Este usuario tiene movimientos o entregas asociados. Puedes archivarlo en lugar de eliminarlo para conservar el historial.</p>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <div class="lg:col-span-2 flex flex-col gap-4">
            {{-- Últimos movimientos --}}
            <div class="bg-white border border-line rounded-xl p-5">
                <h3 class="font-semibold text-sm mb-4 pb-3 border-b border-line">
                    Últimos movimientos ({{ $usuario->movimientos_count }} en total)
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-medium text-muted uppercase border-b border-line">
                                <th class="py-2 pr-4">Fecha</th>
                                <th class="py-2 pr-4">Producto</th>
                                <th class="py-2 pr-4">Tipo</th>
                                <th class="py-2 text-right">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($usuario->movimientos as $movimiento)
                                <tr>
                                    <td class="py-2 pr-4 font-mono text-xs text-muted">{{ $movimiento->fecha_movimiento?->format('d/m/Y H:i') }}</td>
                                    <td class="py-2 pr-4 font-medium text-ink">
                                        <a href="{{ route('movimientos.show', $movimiento) }}" class="hover:text-primary transition-colors">
                                            {{ $movimiento->producto->nombre ?? '—' }}
                                        </a>
                                    </td>
                                    <td class="py-2 pr-4 text-muted">{{ $movimiento->tipo }}</td>
                                    <td class="py-2 text-right font-mono text-xs">{{ $movimiento->cantidad }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-sm text-muted">Este usuario no ha registrado movimientos.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Últimas entregas --}}
            <div class="bg-white border border-line rounded-xl p-5">
                <h3 class="font-semibold text-sm mb-4 pb-3 border-b border-line">
                    Últimas entregas ({{ $usuario->entregas_count }} en total)
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-medium text-muted uppercase border-b border-line">
                                <th class="py-2 pr-4">Fecha</th>
                                <th class="py-2 pr-4">Cliente</th>
                                <th class="py-2 pr-4">Destino</th>
                                <th class="py-2 text-right">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse($usuario->entregas as $entrega)
                                <tr>
                                    <td class="py-2 pr-4 font-mono text-xs text-muted">{{ $entrega->fecha_entrega?->format('d/m/Y H:i') }}</td>
                                    <td class="py-2 pr-4 font-medium text-ink">
                                        <a href="{{ route('entregas.show', $entrega) }}" class="hover:text-primary transition-colors">
                                            {{ $entrega->cliente }}
                                        </a>
                                    </td>
                                    <td class="py-2 pr-4 text-muted">{{ $entrega->destino ?: '—' }}</td>
                                    <td class="py-2 text-right text-muted">{{ $entrega->estado }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-sm text-muted">Este usuario no tiene entregas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Información del usuario --}}
        <div class="lg:col-span-1 bg-white border border-line rounded-xl p-5 self-start">
            <h3 class="font-semibold text-sm mb-4 pb-3 border-b border-line">Información del usuario</h3>

            <div class="mb-4">
                <span class="block text-xs text-muted font-medium mb-1">Estatus del sistema</span>
                @if($usuario->activo)
                    <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-success/10 text-success">Activo</span>
                @else
                    <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-muted/15 text-muted">Archivado</span>
                @endif
                @if($esPropio)
                    <span class="text-xs px-2 py-0.5 rounded-full font-medium bg-surface text-muted ml-1">Tú</span>
                @endif
            </div>

            <div class="mb-4">
                <span class="block text-xs text-muted font-medium mb-1">Rol</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $badgesRol[$usuario->rol] ?? 'bg-muted/15 text-muted' }}">{{ $usuario->rol }}</span>
            </div>

            <div class="mb-4">
                <span class="block text-xs text-muted font-medium mb-1">Correo electrónico</span>
                <p class="text-sm">{{ $usuario->email }}</p>
                <p class="text-xs text-muted mt-0.5">
                    {{ $usuario->email_verified_at ? 'Verificado el ' . $usuario->email_verified_at->format('d/m/Y') : 'Sin verificar' }}
                </p>
            </div>

            <div class="mb-4">
                <span class="block text-xs text-muted font-medium mb-1">Registrado</span>
                <p class="text-sm font-mono">{{ $usuario->created_at?->format('d/m/Y H:i') }}</p>
            </div>

            <div>
                <span class="block text-xs text-muted font-medium mb-1">Última actualización</span>
                <p class="text-sm font-mono">{{ $usuario->updated_at?->format('d/m/Y H:i') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
