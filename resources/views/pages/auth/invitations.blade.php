<x-layouts.app role="municipal_admin" title="Admin invitations">
    <div class="flex flex-wrap items-center justify-between gap-4"><h1 class="font-heading text-3xl font-extrabold">Admin invitations</h1><a href="{{ route('municipal.accounts.index') }}" class="ui-button ui-button-secondary">Back to accounts</a></div>
    @if(session('status'))<p role="status" class="mt-4 rounded-lg border border-success bg-white p-3 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-4 rounded-lg border border-danger bg-white p-3 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <section class="ui-card mt-6 p-6"><h2 class="font-heading text-xl font-bold">Provision a new admin</h2>
        <form method="POST" action="{{ route('municipal.invitations.store') }}" class="mt-5 grid gap-4 md:grid-cols-2" x-data="{ role: @js(old('role', 'barangay_admin')) }">@csrf
            <label class="text-sm font-semibold">Full name<input name="name" value="{{ old('name') }}" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-sm font-semibold">Official email<input name="email" type="email" value="{{ old('email') }}" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-sm font-semibold">Admin role<select name="role" x-model="role" required class="auth-input mt-2 !pr-3"><option value="barangay_admin">Barangay Admin</option><option value="municipal_admin">Municipal Admin</option></select></label>
            <label class="text-sm font-semibold" x-show="role === 'barangay_admin'">Assigned barangay<select name="barangay_id" :required="role === 'barangay_admin'" :disabled="role !== 'barangay_admin'" class="auth-input mt-2 !pr-3"><option value="">Select a barangay</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected(old('barangay_id') == $barangay->id)>{{ $barangay->name }}</option>@endforeach</select></label>
            <button type="submit" class="ui-button ui-button-primary md:col-span-2">Create admin invitation</button>
        </form>
        <p class="mt-4 text-xs text-muted">Municipal invitations require approval by another Municipal Admin before email delivery.</p>
    </section>
    <section class="ui-card mt-6 overflow-hidden"><div class="border-b p-5"><h2 class="font-heading text-xl font-bold">Invitation directory</h2></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[680px] text-left text-sm"><thead class="bg-slate-50 text-muted"><tr><th class="p-4">Name</th><th class="p-4">Email</th><th class="p-4">Role</th><th class="p-4">State</th><th class="p-4">Action</th></tr></thead><tbody>
        @forelse($invitations as $invitation)
            @php
                $state = $invitation->revoked_at ? 'Revoked' : ($invitation->accepted_at ? 'Accepted' : ($invitation->expires_at?->isPast() ? 'Expired' : ($invitation->token_hash ? 'Sent' : 'Awaiting approval')));
            @endphp
            <tr class="border-t align-top"><td class="p-4">{{ $invitation->name }}</td><td class="p-4">{{ $invitation->email }}</td><td class="p-4">{{ $invitation->role->label() }}</td><td class="p-4">{{ $state }}</td><td class="p-4">
                @can('approve', $invitation)<form method="POST" action="{{ route('municipal.invitations.approve', $invitation) }}">@csrf<button type="submit" class="font-semibold text-primary underline">Approve and send</button></form>@endcan
                @can('resend', $invitation)<form method="POST" action="{{ route('municipal.invitations.resend', $invitation) }}" class="mt-2">@csrf<button type="submit" class="font-semibold text-primary underline">Resend invitation</button></form>@endcan
                @can('revoke', $invitation)<details class="mt-2"><summary class="cursor-pointer font-semibold text-danger">Revoke</summary><form method="POST" action="{{ route('municipal.invitations.revoke', $invitation) }}" class="mt-2 grid min-w-52 gap-2">@csrf<label>Reason<textarea name="reason" required minlength="10" maxlength="1000" class="auth-input mt-1 !pr-3"></textarea></label><label>Current password<input name="current_password" type="password" required autocomplete="current-password" class="auth-input mt-1 !pr-3"></label><button type="submit" class="ui-button ui-button-danger">Revoke invitation</button></form></details>@endcan
            </td></tr>
        @empty<tr><td colspan="5" class="p-6 text-center text-muted">No invitations yet.</td></tr>@endforelse
        </tbody></table></div><div class="p-4">{{ $invitations->links() }}</div>
    </section>
</x-layouts.app>
