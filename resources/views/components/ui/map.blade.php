@props(['label' => 'Map'])
<div {{ $attributes->class(['min-h-64 rounded-xl border border-line bg-subtle']) }} role="img" aria-label="{{ $label }}">{{ $slot }}</div>
