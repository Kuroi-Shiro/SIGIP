@props(['name', 'label'])

<div>
    <label for="f-{{ $name }}" class="block text-xs font-medium text-muted mb-1">{{ $label }}</label>
    <input type="date" id="f-{{ $name }}" name="{{ $name }}" value="{{ is_string(request($name)) ? request($name) : '' }}"
           class="px-3 py-2 rounded-lg border border-line bg-white text-sm focus:outline-none focus:border-primary">
</div>
