<x-layouts.auth :title="__('auth_ui.two_factor_setup_title')" :eyebrow="__('auth_ui.account_access')">
    <h2 class="font-heading mt-5 text-3xl font-extrabold">{{ __('auth_ui.two_factor_setup_title') }}</h2><p class="mt-4 text-sm text-muted">{{ __('auth_ui.two_factor_setup_detail') }}</p>
    @if($qrCode)
        <img src="data:image/svg+xml;base64,{{ $qrCode }}" alt="{{ __('auth_ui.two_factor_qr') }}" class="mt-6 size-48">
        <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-5">@csrf<label for="code" class="text-xs font-bold">{{ __('auth_ui.authenticator_code') }}</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required class="auth-input mt-2 !pr-3">@if($errors->any())<p role="alert" class="mt-2 text-xs text-danger">{{ $errors->first() }}</p>@endif<button type="submit" class="ui-button ui-button-primary mt-5 w-full">{{ __('auth_ui.confirm_two_factor') }}</button></form>
    @else
        <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-7">@csrf<button type="submit" class="ui-button ui-button-primary w-full">{{ __('auth_ui.enable_two_factor') }}</button></form>
    @endif
    <form method="POST" action="{{ route('logout') }}" class="mt-5">@csrf<button type="submit" class="text-xs font-bold text-primary">{{ __('auth_ui.sign_out') }}</button></form>
</x-layouts.auth>
