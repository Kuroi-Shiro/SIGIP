@props(['name', 'label', 'opciones' => [], 'todas' => 'Todos'])

<div>
    <label for="f-{{ $name }}" class="block text-xs font-medium text-muted mb-1">{{ $label }}</label>
    <select id="f-{{ $name }}" name="{{ $name }}"
            class="px-3 py-2 rounded-lg border border-line bg-white text-sm focus:outline-none focus:border-primary">
        <option value="">{{ $todas }}</option>
        @foreach($opciones as $valor => $texto)
            <option value="{{ $valor }}" @selected(is_string(request($name)) && request($name) === (string) $valor)>{{ $texto }}</option>
        @endforeach
    </select>
</div>
