<x-layouts.app role="municipal_admin" title="Accounts and access">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h1 class="font-heading text-3xl font-extrabold">Accounts and access</h1><p class="mt-2 text-sm text-muted">Review and manage administrator access in your municipality.</p></div>
        <a href="{{ route('municipal.invitations.index') }}" class="ui-button ui-button-primary">Invite admin</a>
    </div>
    @if(session('status'))<p role="status" class="mt-5 rounded-lg border border-success bg-white p-3 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 rounded-lg border border-danger bg-white p-3 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <section class="ui-card mt-6 overflow-hidden">
        <div class="border-b p-5"><h2 class="font-heading text-xl font-bold">Admin directory</h2></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-muted"><tr><th class="p-4">Admin</th><th class="p-4">Role</th><th class="p-4">Assigned scope</th><th class="p-4">State</th><th class="p-4">Last sign-in</th><th class="p-4">Access action</th></tr></thead>
            <tbody>
            @forelse($accounts as $account)
                <tr class="border-t align-top"><td class="p-4"><strong>{{ $account->name }}</strong><br><span class="text-xs text-muted">{{ $account->email }}</span></td><td class="p-4">{{ $account->role->label() }}</td><td class="p-4">{{ $account->barangay?->name ?? __('ui.municipality') }}</td><td class="p-4">{{ $account->status->label() }}</td><td class="p-4">{{ $account->last_login_at?->format('M j, Y g:i A') ?? 'Never' }}</td><td class="p-4">
                    @can('suspend', $account)
                        <details><summary class="cursor-pointer font-semibold text-danger">Review / suspend</summary><form method="POST" action="{{ route('municipal.accounts.suspend', $account) }}" class="mt-3 grid min-w-52 gap-2">@csrf<label>Reason<textarea name="reason" required minlength="10" maxlength="1000" class="auth-input mt-1 !pr-3"></textarea></label><label>Current password<input name="current_password" type="password" required autocomplete="current-password" class="auth-input mt-1 !pr-3"></label><button type="submit" class="ui-button ui-button-danger">Suspend account</button></form></details>
                    @elsecan('reinstate', $account)
                        <details><summary class="cursor-pointer font-semibold text-primary">Review / reinstate</summary><form method="POST" action="{{ route('municipal.accounts.reinstate', $account) }}" class="mt-3 grid min-w-52 gap-2">@csrf<label>Reason<textarea name="reason" required minlength="10" maxlength="1000" class="auth-input mt-1 !pr-3"></textarea></label><label>Current password<input name="current_password" type="password" required autocomplete="current-password" class="auth-input mt-1 !pr-3"></label><button type="submit" class="ui-button ui-button-primary">Reinstate account</button></form></details>
                    @else<span class="text-xs text-muted">Review only</span>@endcan
                </td></tr>
            @empty<tr><td colspan="6" class="p-6 text-center text-muted">No admin accounts yet.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="p-4">{{ $accounts->links() }}</div>
    </section>
</x-layouts.app>
