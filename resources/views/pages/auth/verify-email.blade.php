<x-layouts.auth :title="__('auth_ui.verify_title')" :eyebrow="__('auth_ui.account_access')">
    <h2 class="font-heading mt-5 text-3xl font-extrabold">{{ __('auth_ui.verify_title') }}</h2><p class="mt-4 text-sm text-muted">{{ __('auth_ui.verify_detail') }}</p>
    @if(session('status'))<p role="status" class="mt-5 rounded-lg bg-success-surface p-3 text-sm text-success">{{ __('auth_ui.verification_sent') }}</p>@endif
    <form method="POST" action="{{ route('verification.send') }}" class="mt-7">@csrf<button type="submit" class="ui-button ui-button-primary w-full">{{ __('auth_ui.resend_verification') }}</button></form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<button type="submit" class="text-xs font-bold text-primary">{{ __('auth_ui.sign_out') }}</button></form>
</x-layouts.auth>
