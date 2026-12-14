@props(['type' => 'info'])
@php
    $styles = [
        'success' => ['border-green-700 bg-green-50 text-green-900', 'check'],
        'error' => ['border-red-700 bg-red-50 text-red-900', 'alert'],
        'warning' => ['border-amber-700 bg-amber-50 text-amber-900', 'alert'],
        'info' => ['border-gray-400 bg-white text-gray-800', 'info'],
    ];
    [$class, $icon] = $styles[$type];
@endphp
<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => "flex gap-3 rounded-md border-l-4 border-y border-r p-3 text-sm {$class}"]) }}>
    <x-icon :name="$icon" class="mt-0.5 size-5 shrink-0" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
