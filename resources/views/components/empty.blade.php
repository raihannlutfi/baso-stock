@props(['title', 'text' => null])
<div class="card px-4 py-10 text-center">
    <p class="font-medium text-gray-900">{{ $title }}</p>
    @if ($text)
        <p class="mt-1 text-sm text-gray-600">{{ $text }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-4 flex justify-center">{{ $slot }}</div>
    @endif
</div>
