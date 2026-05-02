@props([
    'label',
    'name',
    'type' => 'text',
    'autocomplete' => null,
    'hint' => null,
    'browserRequired' => false,
    'ariaRequired' => false,
    /** Default when old() is empty (e.g. first render) */
    'inputValue' => null,
])

@php
    $error = $errors->first($name);
    $inputClasses =
        'block w-full rounded-md border px-3 py-2 text-sm leading-5 text-app-ink shadow-sm transition outline-none placeholder:text-app-muted focus:ring-2';
    $inputClasses .= $error
        ? ' border-red-500 focus:border-red-500 focus:ring-red-200'
        : ' border-slate-300 focus:border-app-focus focus:ring-app-focus';
@endphp

<div {{ $attributes->class(['space-y-2']) }} data-admin-field="{{ $name }}">
    <label for="{{ $name }}" class="block text-sm font-medium text-app-ink-secondary">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $inputValue) }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($browserRequired) required @endif
        @if ($ariaRequired) aria-required="true" @endif
        class="{{ $inputClasses }}"
        aria-invalid="{{ $error ? 'true' : 'false' }}"
        aria-describedby="{{ $name }}-error"
    />
    <p
        id="{{ $name }}-error"
        class="text-sm text-red-600 {{ $error ? '' : 'hidden' }}"
        role="alert"
    >{{ $error }}</p>
    @if ($hint && ! $error)
        <p class="text-xs text-app-muted">{{ $hint }}</p>
    @endif
</div>
