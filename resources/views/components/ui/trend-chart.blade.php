@props(['values' => []])
@php($max = max([1, ...$values]))
<div {{ $attributes->class(['flex h-32 items-end gap-2']) }} role="img" aria-label="{{ implode(', ', $values) }}">
    @foreach($values as $value)<div class="min-w-0 flex-1 rounded-t bg-primary/80" style="height: {{ round($value / $max * 100) }}%"></div>@endforeach
</div>
