@props(['label', 'name', 'hint' => null, 'for' => null])
@php($id = $for ?? $name)
<div {{ $attributes->class('min-w-0') }}>
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="field-error" id="{{ $id }}-error">{{ $message }}</p>
    @enderror
</div>
