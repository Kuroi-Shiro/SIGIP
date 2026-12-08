{{--
    Parcial: campos de un usuario (compartido por create y edit).
    Recibe: $usuario (opcional; null al crear).
--}}
@php
    $usuario = $usuario ?? null;
    $esEdicion = $usuario !== null;
    $input = fn ($campo) => 'w-full border rounded-lg px-3 py-2 text-sm outline-none transition-colors focus:border-primary '
        . ($errors->has($campo) ? 'border-red-500 bg-red-50' : 'border-line');
    $rolActual = old('rol', $usuario?->rol);
    $esPropio = $esEdicion && auth()->id() === $usuario->getKey();
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
    <div class="md:col-span-2">
        <label for="nombre" class="block text-sm font-medium text-ink mb-1">Nombre completo *</label>
        <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $usuario?->nombre) }}"
               placeholder="Ej. María Fernanda López" class="{{ $input('nombre') }}">
        @error('nombre') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-ink mb-1">Correo electrónico *</label>
        <input type="email" id="email" name="email" value="{{ old('email', $usuario?->email) }}"
               placeholder="usuario@sigip.com" class="{{ $input('email') }}">
        @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="rol" class="block text-sm font-medium text-ink mb-1">Rol *</label>
        @if($esPropio)
            <input type="text" id="rol" value="{{ $usuario->rol }}" disabled
                   class="{{ $input('rol') }} bg-surface text-muted cursor-not-allowed">
            <input type="hidden" name="rol" value="{{ $usuario->rol }}">
            <p class="text-xs text-muted mt-1">No puede modificar el rol de su propia cuenta.</p>
        @else
            <select id="rol" name="rol" class="{{ $input('rol') }} bg-white">
                <option value="">Selecciona un rol</option>
                @foreach(['Administrador', 'Empleado'] as $rol)
                    <option value="{{ $rol }}" @selected($rolActual === $rol)>{{ $rol }}</option>
                @endforeach
            </select>
        @endif
        @error('rol') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<div class="mb-6 pt-4 border-t border-line">
    <h3 class="font-semibold text-sm mb-1">Contraseña</h3>
    <p class="text-xs text-muted mb-4">
        @if($esEdicion)
            Déjala en blanco para conservar la contraseña actual.
        @else
            Mínimo 8 caracteres.
        @endif
    </p>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="password" class="block text-sm font-medium text-ink mb-1">
                {{ $esEdicion ? 'Nueva contraseña' : 'Contraseña *' }}
            </label>
            <input type="password" id="password" name="password" autocomplete="new-password"
                   class="{{ $input('password') }}">
            @error('password') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1">
                {{ $esEdicion ? 'Confirmar nueva contraseña' : 'Confirmar contraseña *' }}
            </label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                   class="{{ $input('password_confirmation') }}">
            @error('password_confirmation') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>
</div>