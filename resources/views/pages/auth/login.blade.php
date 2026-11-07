<x-layouts.auth :title="__('auth_ui.welcome_back')" :eyebrow="__('auth_ui.welcome_eyebrow')">
    <h2 class="font-heading mt-3 text-[36px] font-extrabold tracking-[-0.03em]">{{ __('auth_ui.welcome_back') }}</h2>
    <p class="mt-4 text-sm text-muted">{{ __('auth_ui.choose_role') }}</p>
    @if(session('session_expired'))<p role="status" class="mt-4 rounded-lg bg-warning-surface p-3 text-sm text-warning">{{ __('auth_ui.session_expired') }}</p>@endif
    <p class="mb-2 mt-6 text-xs font-bold">{{ __('auth_ui.sign_in_as') }}</p>
    <nav class="grid grid-cols-3 gap-2" aria-label="{{ __('auth_ui.sign_in_as') }}">
        @foreach(['resident', 'barangay', 'municipal'] as $tab)
            <a class="auth-tab" href="{{ route('login', ['role' => $tab]) }}" @if($portal === $tab) aria-current="page" @endif>{{ __('auth_ui.tab_'.$tab) }}</a>
        @endforeach
    </nav>
    @if($portal === 'resident')
        <div class="mt-5 rounded-lg border-l-[3px] border-primary bg-light-blue px-3 py-4 text-xs"><strong class="text-primary">{{ __('auth_ui.resident_note_title') }}</strong><p class="mt-1">{{ __('auth_ui.resident_note_detail') }}</p></div>
    @else
        <div class="mt-5 rounded-lg border-l-[3px] border-primary bg-light-blue px-3 py-4 text-xs">{{ __('auth_ui.admin_note') }}</div>
    @endif
    <form method="POST" action="{{ route('login.store') }}" class="mt-5" x-data="{ showPassword: false }">
        @csrf
        <input type="hidden" name="portal" value="{{ $portal }}">
        <label for="email" class="text-xs font-bold">{{ __('auth_ui.email') }}</label>
        <div class="relative mt-2"><input id="email" name="email" type="email" autocomplete="username" required value="{{ old('email') }}" class="auth-input" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"><x-icon.mail class="pointer-events-none absolute right-3 top-3 size-5 text-muted" /></div>
        @error('email')<p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
        <div class="mt-5 flex justify-between"><label for="password" class="text-xs font-bold">{{ __('auth_ui.password') }}</label><a href="{{ route('password.request') }}" class="text-xs font-bold text-primary">{{ __('auth_ui.forgot_password') }}</a></div>
        <div class="relative mt-8"><input id="password" name="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required class="auth-input" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"><button type="button" x-on:click="showPassword = !showPassword" :aria-label="showPassword ? '{{ __('auth_ui.hide_password') }}' : '{{ __('auth_ui.show_password') }}'" class="absolute right-3 top-3 text-muted"><x-icon.eye class="size-5" /></button></div>
        @error('password')<p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
        <label class="mt-5 flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="remember" value="1" class="size-[18px] accent-primary" @checked(old('remember'))>{{ __('auth_ui.remember') }}</label>
        <button type="submit" class="ui-button ui-button-primary mt-5 w-full">{{ __('auth_ui.sign_in') }}</button>
    </form>
    @if($portal === 'resident')<div class="mt-5 flex items-center justify-between rounded-xl border border-line bg-white p-4 text-xs"><strong>{{ __('auth_ui.first_time') }}</strong><a href="{{ route('register') }}" class="ui-button ui-button-secondary">{{ __('auth_ui.create_account') }}</a></div>@endif
    <p class="mt-5 text-[11px] leading-5 text-muted">{{ __('auth_ui.admin_note') }}</p>
</x-layouts.auth>
