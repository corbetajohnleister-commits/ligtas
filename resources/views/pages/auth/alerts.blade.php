<x-layouts.app :role="$role->value" title="Alerts">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Official advisories</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Alerts</h1>
    <p class="mt-2 text-sm text-muted">{{ $role->value === 'resident' ? 'Current advisories for your barangay and municipality.' : 'Publish and manage official messages in your assigned scope.' }}</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <div class="mt-6 grid gap-5 xl:grid-cols-2">
        <section class="grid h-fit gap-4"><h2 class="font-heading text-xl font-bold">{{ $role->value === 'resident' ? 'Current alerts' : 'Published alerts' }}</h2>
            @forelse($alerts as $alert)
                <article class="ui-card p-5"><div class="flex items-center justify-between gap-3"><span class="text-xs font-bold uppercase text-primary">{{ $alert->severity }}</span><span class="text-xs text-muted">{{ $alert->barangay?->name ?? 'Municipality-wide' }}</span></div>
                    <h3 class="font-heading mt-3 text-lg font-bold">{{ $alert->title }}</h3><p class="mt-2 whitespace-pre-line text-sm">{{ $alert->body }}</p>
                    <p class="mt-4 text-xs text-muted">{{ $alert->published_at?->format('M j, Y g:i A') }} &middot; {{ ucfirst($alert->status) }}@if($alert->expires_at) &middot; Expires {{ $alert->expires_at->format('M j, g:i A') }}@endif</p>
                    @if($role->value === 'resident')<a href="{{ route('resident.alerts.show', $alert) }}" class="mt-4 inline-block text-sm font-semibold text-primary underline">View details{{ $alert->receipts->first()?->acknowledged_at ? ' · Acknowledged' : ($alert->receipts->first()?->read_at ? ' · Read' : ' · New') }}</a>@endif
                    @if($role->value !== 'resident' && $alert->status === 'published')<form method="POST" action="{{ $role->value === 'barangay_admin' ? route('barangay.alerts.withdraw', $alert) : route('municipal.alerts.withdraw', $alert) }}" class="mt-4">@csrf<button type="submit" class="text-sm font-semibold text-danger underline">Withdraw alert</button></form>@endif
                </article>
            @empty<div class="ui-card p-5 text-sm text-muted">No active alerts are recorded for this scope.</div>@endforelse
            {{ $alerts->links() }}
        </section>
        @if($role->value !== 'resident')<section class="ui-card h-fit p-5"><h2 class="font-heading text-xl font-bold">Publish an alert</h2><p class="mt-2 text-sm text-muted">Residents in the selected area will see this message immediately.</p>
            <form method="POST" action="{{ $role->value === 'barangay_admin' ? route('barangay.alerts.publish') : route('municipal.alerts.publish') }}" class="mt-5 grid gap-4">@csrf
                <label class="text-xs font-bold">Severity<select name="severity" required class="auth-input mt-2 !pr-3"><option value="advisory">Advisory</option><option value="warning">Warning</option><option value="critical">Critical</option></select></label>
                @if($role->value === 'municipal_admin')<label class="text-xs font-bold">Audience<select name="barangay_id" class="auth-input mt-2 !pr-3"><option value="">All barangays</option>@foreach(auth()->user()->municipality->barangays as $barangay)<option value="{{ $barangay->id }}">{{ $barangay->name }}</option>@endforeach</select></label>@endif
                <label class="text-xs font-bold">Title<input name="title" value="{{ old('title') }}" required maxlength="180" class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Message<textarea name="body" required maxlength="5000" rows="6" class="auth-input mt-2 !pr-3">{{ old('body') }}</textarea></label>
                <label class="text-xs font-bold">Expires at (optional)<input name="expires_at" type="datetime-local" class="auth-input mt-2 !pr-3"></label>
                <button type="submit" class="ui-button ui-button-primary">Publish alert</button>
            </form></section>@endif
    </div>
</x-layouts.app>
