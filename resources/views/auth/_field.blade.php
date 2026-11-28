<div>
    <label for="{{ $name }}" class="mb-1 block text-sm text-gray-700">{{ $label }}</label>
    <input type="{{ $type ?? 'text' }}" name="{{ $name }}" id="{{ $name }}" value="{{ ($type ?? '') === 'password' ? '' : old($name, $value ?? '') }}"
        @if ($required ?? true) required @endif autocomplete="{{ $autocomplete ?? 'off' }}"
        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-200">
</div>
