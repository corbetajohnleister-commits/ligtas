@props(['role' => 'resident', 'title' => ''])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ __('ui.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menuOpen: false }">
    @php
        $navigation = match ($role) {
            'barangay_admin' => ['dashboard', 'evacuation_centers', 'evacuees', 'resources', 'live_map', 'alerts', 'reports'],
            'municipal_admin' => ['dashboard', 'evacuation_centers', 'evacuees', 'live_map', 'alerts', 'reports', 'accounts_access'],
            default => ['home', 'find_centers', 'my_household', 'alerts', 'report_concern'],
        };
        $icons = [
            'home' => 'house', 'find_centers' => 'map-pin', 'my_household' => 'users',
            'dashboard' => 'layout-dashboard', 'evacuation_centers' => 'building-2',
            'evacuees' => 'users', 'resources' => 'package', 'live_map' => 'map',
            'alerts' => 'bell', 'reports' => 'file-chart-column',
            'report_concern' => 'message-square', 'accounts_access' => 'lock-keyhole',
        ];
    @endphp
    <div class="app-shell">
        <aside class="app-sidebar" id="sidebar" :class="menuOpen ? '' : 'max-lg:hidden'">
            <button type="button" class="mb-4 ml-auto block text-sm lg:hidden" x-on:click="menuOpen = false" aria-label="{{ __('ui.close_menu') }}">&times;</button>
            <div class="mb-10 flex items-center gap-3 px-3"><span class="flex size-10 items-center justify-center rounded-xl bg-primary"><x-icon.shield class="size-6" /></span><div><strong class="font-heading text-lg">{{ __('ui.brand') }}</strong><p class="text-[10px] text-faint">{{ __('ui.system') }}</p></div></div>
            <nav aria-label="{{ __('ui.menu') }}" class="grid gap-1">
                @foreach($navigation as $item)
                    <span class="sidebar-link" @if($loop->first) aria-current="page" @endif><x-dynamic-component :component="'icon.'.$icons[$item]" class="size-5 shrink-0" />{{ __('ui.'.$item) }}</span>
                @endforeach
            </nav>
            <div class="mt-12 rounded-lg bg-white/5 p-3 text-xs text-faint">{{ __('ui.municipality') }}<br><strong class="text-white">{{ __('ui.'.$role) }}</strong></div>
        </aside>
        <div class="app-main">
            <header class="app-topbar"><div class="flex items-center gap-3"><button type="button" class="lg:hidden" x-on:click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="sidebar" aria-label="{{ __('ui.menu') }}"><span class="text-xl">☰</span></button><strong class="font-heading text-sm">{{ __('ui.municipality') }}</strong></div><span class="text-xs text-muted">{{ __('ui.'.$role) }}</span></header>
            <main class="app-content"><x-ui.toast />{{ $slot }}</main>
        </div>
    </div>
</body>
</html>
