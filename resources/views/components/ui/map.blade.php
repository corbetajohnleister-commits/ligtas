@props(['label' => null])
<div {{ $attributes->class(['min-h-64 rounded-xl border border-line bg-subtle']) }} role="img" aria-label="{{ $label ?? __('ui.live_map') }}">{{ $slot }}</div>
