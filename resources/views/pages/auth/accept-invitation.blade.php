<x-layouts.auth title="Accept admin invitation" eyebrow="ACCOUNT ACCESS">
    <h2 class="font-heading mt-5 text-3xl font-extrabold">Accept your invitation</h2>
    <p class="mt-3 text-sm text-muted">{{ $invitation->name }}, set a password for {{ $invitation->email }}. You will then set up two-factor authentication.</p>
    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-7 space-y-4">
        @csrf
        <div><label for="password" class="text-xs font-bold">Password</label><input id="password" name="password" type="password" required autocomplete="new-password" class="auth-input mt-2 !pr-3">@error('password')<p role="alert" class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
        <div><label for="password_confirmation" class="text-xs font-bold">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="auth-input mt-2 !pr-3"></div>
        <p class="text-xs text-muted">Use at least 12 characters with upper and lowercase letters, a number, and a symbol.</p>
        <button type="submit" class="ui-button ui-button-primary w-full">Continue to two-factor setup</button>
    </form>
</x-layouts.auth>
