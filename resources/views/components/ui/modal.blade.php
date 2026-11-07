@props(['name', 'title'])
<div x-show="modal === '{{ $name }}'" x-trap.noscroll="modal === '{{ $name }}'" x-cloak x-on:keydown.escape.window="modal = null" class="fixed inset-0 z-50 flex items-center justify-center bg-navy/60 p-4" role="presentation">
    <section role="dialog" aria-modal="true" aria-label="{{ $title }}" class="ui-card w-full max-w-lg p-6" x-on:click.outside="modal = null">
        <div class="mb-5 flex items-center justify-between"><h2 class="font-heading text-lg font-bold">{{ $title }}</h2><button type="button" x-on:click="modal = null" aria-label="{{ __('ui.close') }}" class="text-muted">&times;</button></div>
        {{ $slot }}
    </section>
</div>
