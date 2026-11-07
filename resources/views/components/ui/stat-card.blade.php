@props(['label', 'value', 'detail' => null])
<x-ui.card {{ $attributes->class(['p-5']) }}>
    <p class="text-xs text-muted">{{ $label }}</p>
    <p class="font-heading mt-2 text-3xl font-extrabold">{{ $value }}</p>
    @if($detail)<p class="mt-2 text-xs text-muted">{{ $detail }}</p>@endif
</x-ui.card>
