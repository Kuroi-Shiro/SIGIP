{{-- Campo de imagen: archivo desde la computadora o URL (Imgur, etc.). $producto es opcional (edición). --}}
@php
    $actual = isset($producto) ? $producto->urlImagen : null;
    $requerida = ! isset($producto);
@endphp

<div class="mb-6">
    <label class="block text-sm font-medium text-ink mb-1">Imagen {{ $requerida ? '*' : '' }}</label>

    @if($actual)
        <div class="flex items-center gap-3 mb-3">
            <img src="{{ $actual }}" alt="Imagen actual" class="w-16 h-16 rounded-lg object-cover border border-line">
            <p class="text-xs text-muted">Imagen actual. Sube o enlaza otra solo si deseas reemplazarla.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="imagen" class="block text-xs text-muted mb-1">Subir desde tu computadora</label>
            <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp"
                   @class([
                       'w-full border rounded-lg px-3 py-2 text-sm bg-white file:mr-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1 file:text-sm',
                       'border-red-500 bg-red-50' => $errors->has('imagen'),
                       'border-line' => ! $errors->has('imagen'),
                   ])>
            <p class="text-xs text-muted mt-1">JPG, PNG o WebP. Máximo 2 MB.</p>
            @error('imagen') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="imagen_url" class="block text-xs text-muted mb-1">O pega un enlace de imagen</label>
            <input type="url" id="imagen_url" name="imagen_url" value="{{ old('imagen_url') }}"
                   placeholder="https://i.imgur.com/ejemplo.jpg"
                   @class([
                       'w-full border rounded-lg px-3 py-2 text-sm outline-none transition-colors focus:border-primary',
                       'border-red-500 bg-red-50' => $errors->has('imagen_url'),
                       'border-line' => ! $errors->has('imagen_url'),
                   ])>
            <p class="text-xs text-muted mt-1">Usa el enlace directo a la imagen (en Imgur: clic derecho → «Copiar dirección de imagen»).</p>
            @error('imagen_url') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>
    <p class="text-xs text-muted mt-2">Si completas ambos, se usará el archivo.</p>
</div>
