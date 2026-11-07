<x-layouts.auth :title="__('auth_ui.forgot_title')" :eyebrow="__('auth_ui.account_access')">
    <h2 class="font-heading mt-5 text-3xl font-extrabold">{{ __('auth_ui.forgot_title') }}</h2><p class="mt-4 text-sm text-muted">{{ __('auth_ui.forgot_detail') }}</p>
    @if(session('status'))<p role="status" class="mt-5 rounded-lg bg-success-surface p-3 text-sm text-success">{{ __('auth_ui.reset_requested') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-7">@csrf<label for="email" class="text-xs font-bold">{{ __('auth_ui.email') }}</label><input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}" class="auth-input mt-2 !pr-3">@error('email')<p role="alert" class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror<button class="ui-button ui-button-primary mt-5 w-full" type="submit">{{ __('auth_ui.send_reset') }}</button></form>
    <a href="{{ route('login') }}" class="mt-5 inline-block text-xs font-bold text-primary">{{ __('auth_ui.back_to_login') }}</a>
</x-layouts.auth>
