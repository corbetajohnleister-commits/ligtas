@props(['title', 'eyebrow', 'promise' => __('auth_ui.promise'), 'promiseDetail' => __('auth_ui.promise_detail'), 'compact' => false])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} · {{ __('ui.brand') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body>
    <div class="auth-shell">
        <aside class="auth-brand">
            <div class="flex items-center gap-3"><span class="flex size-[42px] items-center justify-center rounded-xl bg-primary"><x-icon.shield class="size-6" /></span><div><strong class="font-heading text-[20px] font-extrabold">{{ __('ui.brand') }}</strong><p class="text-[9px] text-faint">{{ __('ui.network') }}</p></div></div>
            <div class="auth-brand-promise"><span class="flex size-[58px] items-center justify-center rounded-[14px] border border-white/10 bg-primary/20 text-[#8cc4ff]"><x-icon.shield-check class="size-[29px]" /></span><h1 class="font-heading mt-6 whitespace-pre-line text-[50px] font-extrabold leading-[1.15] tracking-[-0.02em]">{{ $promise }}</h1><p class="text-[16px] leading-6 text-[#b3c6d8] {{ $compact ? 'mt-6' : 'mt-[76px]' }}">{{ $promiseDetail }}</p><div class="mt-6 flex gap-6 text-xs text-[#d6e6f4]"><span>{{ __('auth_ui.live_operations') }}</span><span>{{ __('auth_ui.community_care') }}</span></div></div>
            <p class="auth-brand-footer mt-auto text-xs text-[#92aac0]">{{ __('ui.brand') }} {{ __('ui.system') }}</p>
        </aside>
        <main class="auth-form-panel">
            <a href="{{ route('centers.index') }}" class="text-xs text-muted">{{ __('auth_ui.back_to_centers') }}</a>
            <div class="auth-form-content {{ $compact ? 'auth-form-content-compact' : '' }}"><p class="text-[10px] font-bold uppercase text-primary">{{ $eyebrow }}</p>{{ $slot }}</div>
            <p class="mt-7 text-[11px] text-muted">{{ __('auth_ui.support') }} <a href="mailto:support@ligtas.gov" class="hover:text-primary">support@ligtas.gov</a></p>
        </main>
    </div>
</body>
</html>
