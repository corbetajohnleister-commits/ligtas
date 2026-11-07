@props(['role' => 'resident', 'title' => ''])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ __('ui.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menuOpen: false, wide: window.innerWidth >= 1024 }" x-on:resize.window="wide = window.innerWidth >= 1024">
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
        $destinations = [
            'home' => 'resident.home',
            'dashboard' => $role === 'barangay_admin' ? 'barangay.dashboard' : 'municipal.dashboard',
            'find_centers' => 'resident.centers.index',
            'my_household' => 'resident.household.show',
            'accounts_access' => 'municipal.accounts.index',
            'evacuation_centers' => $role === 'barangay_admin' ? 'barangay.centers.index' : 'municipal.centers.index',
            'evacuees' => $role === 'barangay_admin' ? 'barangay.evacuees.index' : 'municipal.evacuees.index',
            'live_map' => $role === 'barangay_admin' ? 'barangay.map.index' : 'municipal.map.index',
            'reports' => $role === 'barangay_admin' ? 'barangay.reports.index' : 'municipal.reports.index',
            'resources' => 'barangay.resources.index',
            'alerts' => match ($role) { 'barangay_admin' => 'barangay.alerts.index', 'municipal_admin' => 'municipal.alerts.index', default => 'resident.alerts.index' },
            'report_concern' => 'resident.concerns.index',
        ];
        $scopeName = auth()->user()?->municipality?->name ?? __('ui.municipality');
        $localName = auth()->user()?->barangay?->name;
        $scopeLabel = $role === 'municipal_admin' ? $scopeName.' / All barangays' : ($localName ? $localName.' / '.$scopeName : $scopeName);
    @endphp
    <div class="app-shell">
        <aside class="app-sidebar" id="sidebar" x-show="wide || menuOpen" x-cloak x-trap.noscroll="menuOpen" x-on:keydown.escape.window="menuOpen = false">
            <button type="button" class="mb-4 ml-auto block text-sm lg:hidden" x-on:click="menuOpen = false" aria-label="{{ __('ui.close_menu') }}">&times;</button>
            <div class="mb-6 flex items-center gap-3 border-b border-white/20 px-2 pb-6"><span class="flex size-[42px] items-center justify-center rounded-xl bg-primary"><x-icon.shield class="size-6" /></span><div><strong class="font-heading text-lg">{{ __('ui.brand') }}</strong><p class="text-[9px] text-faint">{{ __('ui.network') }}</p></div></div>
            <nav aria-label="{{ __('ui.menu') }}" class="grid gap-1">
                @foreach($navigation as $item)
                    <a href="{{ route($destinations[$item]) }}" class="sidebar-link" @if(request()->routeIs($destinations[$item])) aria-current="page" @endif><x-dynamic-component :component="'icon.'.$icons[$item]" class="size-5 shrink-0" />{{ __('ui.'.$item) }}</a>
                @endforeach
            </nav>
            <div class="mt-6 rounded-lg bg-white/5 p-3 text-[10px] text-faint"><span>{{ __('ui.current_scope') }}</span><br><strong class="text-xs text-white">{{ __('ui.'.$role) }} · {{ $scopeLabel }}</strong><br><span>{{ __('ui.scope_detail_'.$role) }}</span></div>
            @auth<form method="POST" action="{{ route('logout') }}" class="mt-auto pt-8">@csrf<button type="submit" class="sidebar-link w-full text-left">{{ __('auth_ui.sign_out') }}</button></form>@endauth
        </aside>
        <div class="app-main">
            <header class="app-topbar"><div class="flex items-center gap-3"><button type="button" class="lg:hidden" x-on:click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="sidebar" aria-label="{{ __('ui.menu') }}"><span class="text-xl">☰</span></button><span class="text-xs"><strong class="text-primary">{{ __('ui.'.$role) }}</strong> &nbsp;|&nbsp; {{ $scopeLabel }}</span></div><time class="text-xs text-muted">{{ (config('ligtas.demo_now') ? \Illuminate\Support\Carbon::parse(config('ligtas.demo_now'), config('ligtas.timezone')) : now(config('ligtas.timezone')))->format('l, F j, Y • g:i A') }}</time></header>
            <main class="app-content"><x-ui.toast />{{ $slot }}</main>
        </div>
    </div>
</body>
</html>
