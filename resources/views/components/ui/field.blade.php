@props(['label', 'name', 'type' => 'text', 'value' => ''])
<label class="block text-xs font-bold text-ink" for="{{ $name }}">{{ $label }}</label>
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->class(['ui-field mt-2']) }}>
@error($name)<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
