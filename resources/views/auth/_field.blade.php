@php $isPassword = ($type ?? '') === 'password'; @endphp
<div>
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>
    <div class="relative">
        <input type="{{ $type ?? 'text' }}" name="{{ $name }}" id="{{ $name }}" value="{{ $isPassword ? '' : old($name, $value ?? '') }}"
            @if ($required ?? true) required @endif @if ($autofocus ?? false) autofocus @endif autocomplete="{{ $autocomplete ?? 'off' }}" class="field {{ $isPassword ? 'pr-12' : '' }}">
        @if ($isPassword)
            <button type="button" class="icon-btn absolute right-0 top-0" aria-label="Password দেখান" aria-pressed="false" data-reveal="{{ $name }}">
                <i class="fas fa-eye text-sm"></i>
            </button>
        @endif
    </div>
</div>
