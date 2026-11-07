<x-layouts.auth :title="__('auth_ui.confirm_title')" :eyebrow="__('auth_ui.account_access')">
    <h2 class="font-heading mt-5 text-3xl font-extrabold">{{ __('auth_ui.confirm_title') }}</h2><p class="mt-4 text-sm text-muted">{{ __('auth_ui.confirm_detail') }}</p>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-7">@csrf<label for="password" class="text-xs font-bold">{{ __('auth_ui.password') }}</label><input id="password" name="password" type="password" required autocomplete="current-password" class="auth-input mt-2 !pr-3">@error('password')<p role="alert" class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror<button type="submit" class="ui-button ui-button-primary mt-5 w-full">{{ __('auth_ui.confirm_action') }}</button></form>
</x-layouts.auth>
