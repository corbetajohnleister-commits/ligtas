<x-layouts.app :role="$role->value" :title="$section === 'dashboard' ? 'Dashboard' : ($section === 'map' ? 'Live map' : 'Reports')">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">{{ $role->value === 'barangay_admin' ? 'Barangay operations' : 'Municipal coordination' }}</p>
    <h1 class="font-heading mt-2 text-3xl font-extrabold">{{ $section === 'dashboard' ? 'Dashboard' : ($section === 'map' ? 'Live map' : 'Reports') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ $section === 'map' ? 'Live center occupancy on an illustrative demo map. Markers are not verified routes or emergency directions.' : 'Live figures from centers in your assigned scope.' }}</p>
    @if($section === 'reports')<div class="mt-5 flex flex-wrap gap-3"><a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.reports.export', ['type' => 'centers']) : route('municipal.reports.export', ['type' => 'centers']) }}">Export centers CSV</a><a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.reports.export', ['type' => 'concerns']) : route('municipal.reports.export', ['type' => 'concerns']) }}">Export concerns CSV</a></div>@endif
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="ui-card p-5"><p class="text-xs text-muted">Centers</p><strong class="font-heading mt-2 block text-3xl">{{ $centers->count() }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">People checked in</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($people) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Households</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($households) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Available spaces</p><strong class="font-heading mt-2 block text-3xl">{{ number_format(max(0, $capacity - $people)) }}</strong></div>
    </div>
    @if($section === 'map')<section class="ui-card mt-6 overflow-hidden"><div class="border-b p-5"><h2 class="font-heading text-xl font-bold">Center status map</h2><p class="mt-1 text-xs text-muted">Illustrative positions for the fictional Malisbong demo. Select a marker for live center details.</p></div>
        @if($mapPoints->isNotEmpty())<div class="relative h-[380px] overflow-hidden bg-slate-100">
            <svg aria-hidden="true" viewBox="0 0 1000 380" preserveAspectRatio="none" class="absolute inset-0 size-full"><rect width="1000" height="380" fill="#edf5f3"/><path d="M0 50C130 95 205 18 365 70S620 145 1000 30M0 250C160 190 275 295 430 225S705 140 1000 270" fill="none" stroke="#d2e3dc" stroke-width="38"/><path d="M-10 315C150 280 240 332 420 295S740 320 1010 160" fill="none" stroke="#afd6df" stroke-width="24"/><path d="M70 0L260 380M360 0L550 380M720 0L910 380M0 150L1000 95M0 330L1000 275" fill="none" stroke="#ffffff" stroke-width="8"/></svg>
            @foreach($mapPoints as $point)<a href="{{ request()->fullUrlWithQuery(['selected' => $point['center']->ulid]) }}" style="left: {{ $point['x'] }}%; top: {{ $point['y'] }}%" class="absolute z-10 flex size-9 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-2 border-white text-xs font-bold text-white shadow-md {{ $selectedCenter?->id === $point['center']->id ? 'bg-primary ring-4 ring-primary/30' : ($point['center']->occupancy_people >= $point['center']->capacity ? 'bg-danger' : 'bg-emerald-600') }}" aria-label="Select {{ $point['center']->name }}">{{ $loop->iteration }}</a>@endforeach
            <p class="absolute bottom-3 left-3 rounded bg-white/90 px-3 py-2 text-xs font-semibold text-slate-700">Illustrative demo layout &middot; No route guidance</p>
        </div>
        @else<div class="p-5 text-sm text-muted">No center coordinates have been recorded in this scope.</div>@endif
        @if($selectedCenter)<div class="grid gap-3 border-t p-5 sm:grid-cols-3"><div><p class="text-xs text-muted">Selected center</p><strong class="font-heading">{{ $selectedCenter->name }}</strong><p class="text-xs">{{ $selectedCenter->barangay->name }}</p></div><div><p class="text-xs text-muted">Occupancy</p><strong class="font-heading">{{ $selectedCenter->occupancy_people }} / {{ $selectedCenter->capacity }}</strong><p class="text-xs">{{ $selectedCenter->occupancy_households }} households</p></div><div><p class="text-xs text-muted">Status</p><strong class="font-heading">{{ ucfirst($selectedCenter->operating_status->value) }}</strong><p class="text-xs">{{ max(0, $selectedCenter->capacity - $selectedCenter->occupancy_people) }} spaces available</p></div></div>@endif
    </section>@endif
    @if($section === 'map')<section class="mt-6 grid gap-4"><h2 class="font-heading text-xl font-bold">Reported incidents</h2>
        @forelse($incidents as $incident)<article class="ui-card p-5"><div class="flex flex-wrap justify-between gap-3"><div><strong>{{ $incident->title }}</strong><p class="mt-1 text-xs text-muted">{{ $incident->reference }} &middot; {{ $incident->barangay->name }} &middot; {{ $incident->location }}</p></div><span class="text-xs font-bold uppercase text-primary">{{ str_replace('_', ' ', $incident->status) }}</span></div>
            @if($incident->description)<p class="mt-3 whitespace-pre-line text-sm">{{ $incident->description }}</p>@endif
            <form method="POST" action="{{ $role->value === 'barangay_admin' ? route('barangay.incidents.update', $incident) : route('municipal.incidents.update', $incident) }}" class="mt-4 grid gap-3 border-t pt-4 md:grid-cols-[180px_1fr_auto]">@csrf
                <label class="text-xs font-bold">Status<select name="status" class="auth-input mt-2 !pr-3">@foreach(['reported' => 'Reported', 'road_closed' => 'Road closed', 'escalated' => 'Escalated', 'resolved' => 'Resolved'] as $value => $label)<option value="{{ $value }}" @selected($incident->status === $value)>{{ $label }}</option>@endforeach</select></label>
                <label class="text-xs font-bold">Lead agency<input name="lead_agency" value="{{ $incident->lead_agency }}" class="auth-input mt-2 !pr-3"></label>
                <button type="submit" class="ui-button ui-button-primary self-end">Update incident</button>
            </form>
        </article>@empty<div class="ui-card p-5 text-sm text-muted">No incidents have been reported in this scope.</div>@endforelse
    </section>
    @if($role->value === 'barangay_admin')<section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Report local incident</h2>
        <form method="POST" action="{{ route('barangay.incidents.store') }}" class="mt-4 grid gap-4 md:grid-cols-2">@csrf
            <label class="text-xs font-bold">Type<select name="type" class="auth-input mt-2 !pr-3"><option value="road_closure">Road closure</option><option value="flooding">Flooding</option><option value="other">Other</option></select></label>
            <label class="text-xs font-bold">Status<select name="status" class="auth-input mt-2 !pr-3"><option value="reported">Reported</option><option value="road_closed">Road closed</option></select></label>
            <label class="text-xs font-bold">Title<input name="title" required maxlength="180" class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Location<input name="location" required maxlength="255" class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold md:col-span-2">Description<textarea name="description" maxlength="3000" rows="3" class="auth-input mt-2 !pr-3"></textarea></label>
            <button type="submit" class="ui-button ui-button-primary">Report incident</button>
        </form>
    </section>@endif
    @endif
    <section class="ui-card mt-6 overflow-hidden"><div class="flex flex-wrap items-center justify-between gap-3 border-b p-5"><h2 class="font-heading text-xl font-bold">{{ $section === 'reports' ? 'Capacity report' : 'Center status' }}</h2>
        <a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.centers.index') : route('municipal.centers.index') }}">Open center directory</a></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm"><thead class="bg-slate-50 text-muted"><tr><th class="p-3">Center</th><th class="p-3">Barangay</th><th class="p-3">People</th><th class="p-3">Households</th><th class="p-3">Capacity</th><th class="p-3">Usage</th></tr></thead><tbody>
            @forelse($centers as $center)<tr class="border-t"><td class="p-3 font-semibold">{{ $center->name }}<p class="font-normal text-xs text-muted">{{ $center->address }}</p></td><td class="p-3">{{ $center->barangay->name }}</td><td class="p-3">{{ $center->occupancy_people }}</td><td class="p-3">{{ $center->occupancy_households }}</td><td class="p-3">{{ $center->capacity }}</td><td class="p-3">{{ $center->capacity ? round($center->occupancy_people / $center->capacity * 100) : 0 }}%</td></tr>
            @empty<tr><td colspan="6" class="p-5 text-center text-muted">No centers are recorded in your scope.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    @if($section === 'dashboard' && $role->value === 'municipal_admin')<section class="mt-6 grid gap-4"><h2 class="font-heading text-xl font-bold">Municipal supply requests</h2>
        @forelse($supplyRequests as $supplyRequest)<article class="ui-card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><strong>{{ $supplyRequest->reference }}</strong><p class="mt-1 text-sm">{{ $supplyRequest->barangay->name }} requests {{ $supplyRequest->quantity }} {{ $supplyRequest->item->unit }} of {{ $supplyRequest->item->name }}</p><p class="mt-2 text-xs text-muted">{{ $supplyRequest->reason }}</p></div><span class="text-xs font-bold uppercase text-primary">{{ $supplyRequest->status }}</span></div>
            @if(in_array($supplyRequest->status, ['pending', 'approved']))<form method="POST" action="{{ route('municipal.supply-requests.review', $supplyRequest) }}" class="mt-4 grid gap-3 border-t pt-4 md:grid-cols-[170px_1fr_auto]">@csrf
                <label class="text-xs font-bold">Decision<select name="decision" class="auth-input mt-2 !pr-3">@if($supplyRequest->status === 'pending')<option value="approved">Approve</option><option value="rejected">Reject</option>@else<option value="dispatched">Mark dispatched</option>@endif</select></label>
                <label class="text-xs font-bold">Review note<input name="note" required minlength="5" class="auth-input mt-2 !pr-3"></label>
                <button type="submit" class="ui-button ui-button-primary self-end">Save decision</button>
            </form>@endif
        </article>@empty<div class="ui-card p-5 text-sm text-muted">No supply requests need municipal action.</div>@endforelse
    </section>@endif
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
