@props(['tone' => 'info'])
<span {{ $attributes->class(['ui-pill', 'ui-pill-'.$tone]) }}>{{ $slot }}</span>
