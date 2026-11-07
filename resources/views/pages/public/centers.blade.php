<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('ui.find_centers') }} · {{ __('ui.brand') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body>
    <header class="border-b border-line bg-white px-6 py-4"><div class="mx-auto flex max-w-6xl items-center justify-between"><a href="{{ route('centers.index') }}" class="flex items-center gap-2 text-primary"><x-icon.shield class="size-7" /><strong class="font-heading text-lg text-ink">{{ __('ui.brand') }}</strong></a><a class="ui-button ui-button-primary" href="{{ route('login') }}">{{ __('auth_ui.sign_in') }}</a></div></header>
    <main class="mx-auto max-w-6xl p-6"><p class="text-[10px] font-bold uppercase tracking-wide text-primary">Public information</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Find a safe center</h1><p class="mt-2 text-sm text-muted">{{ __('public.centers_detail') }}</p><x-ui.center-finder :$centers :$selected :$barangays :$selectedBarangay :$status :$search :$capacity :action="route('centers.index')" /></main>
</body>
</html>
