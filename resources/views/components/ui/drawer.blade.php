@props(['name', 'title'])
<div x-show="drawer === '{{ $name }}'" x-trap.noscroll="drawer === '{{ $name }}'" x-cloak x-on:keydown.escape.window="drawer = null" class="fixed inset-0 z-50 bg-navy/60" role="presentation">
    <section role="dialog" aria-modal="true" aria-label="{{ $title }}" class="absolute inset-y-0 right-0 w-full max-w-md overflow-y-auto bg-white p-6" x-on:click.outside="drawer = null">
        <div class="mb-5 flex items-center justify-between"><h2 class="font-heading text-lg font-bold">{{ $title }}</h2><button type="button" x-on:click="drawer = null" aria-label="{{ __('ui.close') }}" class="text-muted">&times;</button></div>
        {{ $slot }}
    </section>
</div>
