<x-layouts.app role="municipal_admin" title="Admin invitations">
    <h1 class="font-heading text-3xl font-extrabold">Admin invitations</h1>
    @if(session('status'))<p role="status" class="mt-4 rounded-lg border border-success p-3 text-sm">{{ session('status') }}</p>@endif
    <section class="ui-card mt-6 p-6"><h2 class="font-heading text-xl font-bold">Provision a new admin</h2>
        <form method="POST" action="{{ route('municipal.invitations.store') }}" class="mt-5 grid gap-4 md:grid-cols-2" x-data="{ role: '{{ old('role', 'barangay_admin') }}' }">@csrf
            <label class="text-sm font-semibold">Full name<input name="name" value="{{ old('name') }}" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-sm font-semibold">Official email<input name="email" type="email" value="{{ old('email') }}" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-sm font-semibold">Admin role<select name="role" x-model="role" required class="auth-input mt-2 !pr-3"><option value="barangay_admin">Barangay Admin</option><option value="municipal_admin">Municipal Admin</option></select></label>
            <label class="text-sm font-semibold" x-show="role === 'barangay_admin'">Assigned barangay<select name="barangay_id" :required="role === 'barangay_admin'" :disabled="role !== 'barangay_admin'" class="auth-input mt-2 !pr-3"><option value="">Select a barangay</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected(old('barangay_id') == $barangay->id)>{{ $barangay->name }}</option>@endforeach</select></label>
            @if($errors->any())<p role="alert" class="text-sm text-danger md:col-span-2">{{ $errors->first() }}</p>@endif
            <button type="submit" class="ui-button ui-button-primary md:col-span-2">Create admin invitation</button>
        </form>
        <p class="mt-4 text-xs text-muted">Municipal invitations require approval by another Municipal Admin before email delivery.</p>
    </section>
    <section class="ui-card mt-6 p-6"><h2 class="font-heading text-xl font-bold">Invitation directory</h2><div class="mt-4 overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="p-2">Name</th><th class="p-2">Email</th><th class="p-2">Role</th><th class="p-2">State</th><th class="p-2">Action</th></tr></thead><tbody>@forelse($invitations as $invitation)<tr class="border-t"><td class="p-2">{{ $invitation->name }}</td><td class="p-2">{{ $invitation->email }}</td><td class="p-2">{{ $invitation->role->label() }}</td><td class="p-2">{{ $invitation->accepted_at ? 'Accepted' : ($invitation->approved_at || $invitation->role->value === 'barangay_admin' ? 'Sent' : 'Awaiting approval') }}</td><td class="p-2">@can('approve', $invitation)<form method="POST" action="{{ route('municipal.invitations.approve', $invitation) }}">@csrf<button class="text-primary underline">Approve and send</button></form>@endcan</td></tr>@empty<tr><td colspan="5" class="p-3 text-muted">No invitations yet.</td></tr>@endforelse</tbody></table></div>{{ $invitations->links() }}</section>
</x-layouts.app>
