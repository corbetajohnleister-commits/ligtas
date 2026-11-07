@props(['label', 'name'])
<label class="block text-xs font-bold text-ink" for="{{ $name }}">{{ $label }}</label>
<select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['ui-field mt-2']) }}>{{ $slot }}</select>
@error($name)<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
