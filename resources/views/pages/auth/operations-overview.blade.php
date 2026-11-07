<x-layouts.app :role="$role->value" :title="$section === 'dashboard' ? 'Dashboard' : ($section === 'map' ? 'Live map' : 'Reports')">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">{{ $role->value === 'barangay_admin' ? 'Barangay operations' : 'Municipal coordination' }}</p>
    <h1 class="font-heading mt-2 text-3xl font-extrabold">{{ $section === 'dashboard' ? 'Dashboard' : ($section === 'map' ? 'Live map' : 'Reports') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ $section === 'map' ? 'Center locations and current occupancy. Map markers appear when verified coordinates are recorded.' : 'Live figures from centers in your assigned scope.' }}</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="ui-card p-5"><p class="text-xs text-muted">Centers</p><strong class="font-heading mt-2 block text-3xl">{{ $centers->count() }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">People checked in</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($people) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Households</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($households) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Available spaces</p><strong class="font-heading mt-2 block text-3xl">{{ number_format(max(0, $capacity - $people)) }}</strong></div>
    </div>
    <section class="ui-card mt-6 overflow-hidden"><div class="flex flex-wrap items-center justify-between gap-3 border-b p-5"><h2 class="font-heading text-xl font-bold">{{ $section === 'reports' ? 'Capacity report' : 'Center status' }}</h2>
        <a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.centers.index') : route('municipal.centers.index') }}">Open center directory</a></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm"><thead class="bg-slate-50 text-muted"><tr><th class="p-3">Center</th><th class="p-3">Barangay</th><th class="p-3">People</th><th class="p-3">Households</th><th class="p-3">Capacity</th><th class="p-3">Usage</th></tr></thead><tbody>
            @forelse($centers as $center)<tr class="border-t"><td class="p-3 font-semibold">{{ $center->name }}<p class="font-normal text-xs text-muted">{{ $center->address }}</p></td><td class="p-3">{{ $center->barangay->name }}</td><td class="p-3">{{ $center->occupancy_people }}</td><td class="p-3">{{ $center->occupancy_households }}</td><td class="p-3">{{ $center->capacity }}</td><td class="p-3">{{ $center->capacity ? round($center->occupancy_people / $center->capacity * 100) : 0 }}%</td></tr>
            @empty<tr><td colspan="6" class="p-5 text-center text-muted">No centers are recorded in your scope.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    @if($section === 'reports')<section class="mt-6 grid gap-4"><h2 class="font-heading text-xl font-bold">{{ $role->value === 'barangay_admin' ? 'Resident concern queue' : 'Escalated concerns' }}</h2>
        @forelse($concerns as $concern)<article class="ui-card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><strong>{{ $concern->reference }}</strong><p class="mt-1 text-sm">{{ ucfirst(str_replace('_', ' ', $concern->category)) }} &middot; {{ $concern->barangay->name }} &middot; {{ $concern->location }}</p></div><span class="text-xs font-bold uppercase text-primary">{{ str_replace('_', ' ', $concern->status) }}</span></div>
            @if($role->value === 'barangay_admin')<p class="mt-3 whitespace-pre-line text-sm">{{ $concern->description }}</p>@endif
            @if($role->value === 'barangay_admin' && $concern->resolution_note)<p class="mt-3 text-sm text-muted">Latest response: {{ $concern->resolution_note }}</p>@endif
            @if(($role->value === 'barangay_admin' && in_array($concern->status, ['submitted', 'in_progress'])) || ($role->value === 'municipal_admin' && in_array($concern->status, ['escalated', 'under_review'])))
                <form method="POST" action="{{ $role->value === 'barangay_admin' ? route('barangay.concerns.update', $concern) : route('municipal.concerns.update', $concern) }}" class="mt-4 grid gap-3 border-t pt-4 md:grid-cols-[180px_1fr_auto]">@csrf
                    <label class="text-xs font-bold">Action<select name="status" class="auth-input mt-2 !pr-3">@if($role->value === 'barangay_admin')<option value="in_progress">In progress</option><option value="escalated">Escalate</option><option value="resolved">Resolve</option>@else<option value="under_review">Under review</option><option value="resolved">Resolve</option>@endif</select></label>
                    <label class="text-xs font-bold">Response note<input name="note" required minlength="5" maxlength="2000" class="auth-input mt-2 !pr-3"></label>
                    <button type="submit" class="ui-button ui-button-primary self-end">Save response</button>
                </form>
            @endif
        </article>@empty<div class="ui-card p-5 text-sm text-muted">No concerns are currently in this queue.</div>@endforelse
        {{ $concerns->links() }}
    </section>@endif
    @if($section === 'dashboard')<div class="mt-6 flex flex-wrap gap-3"><a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.evacuees.index') : route('municipal.evacuees.index') }}">View evacuees</a><a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.reports.index') : route('municipal.reports.index') }}">View reports</a></div>@endif
</x-layouts.app>
