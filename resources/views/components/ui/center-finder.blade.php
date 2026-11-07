@props(['centers', 'selected', 'barangays', 'selectedBarangay', 'status', 'search', 'capacity', 'action'])
<form method="GET" action="{{ $action }}" class="ui-card mt-6 grid gap-4 p-5 md:grid-cols-4">
    <label class="text-xs font-bold">Search centers<input name="q" value="{{ $search }}" placeholder="Center, address, or barangay" class="auth-input mt-2 !pr-3"></label>
    <label class="text-xs font-bold">Locality<select name="barangay" class="auth-input mt-2 !pr-3"><option value="all" @selected($selectedBarangay === 'all')>All barangays</option>@foreach($barangays as $barangay)<option value="{{ $barangay->ulid }}" @selected($selectedBarangay === $barangay->ulid)>{{ $barangay->name }}</option>@endforeach</select></label>
    <label class="text-xs font-bold">Status<select name="status" class="auth-input mt-2 !pr-3"><option value="open" @selected($status === 'open')>Open centers</option><option value="near" @selected($status === 'near')>Near capacity</option><option value="all" @selected($status === 'all')>All statuses</option></select></label>
    <button type="submit" class="ui-button ui-button-primary self-end">Apply filters</button>
</form>
<p class="mt-5 text-sm text-muted">{{ $centers->total() }} {{ \Illuminate\Support\Str::plural('center', $centers->total()) }} found</p>
<div class="mt-4 grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.8fr)]">
    <section aria-label="Center list" class="grid content-start gap-3">
        @forelse($centers as $center)
            @php
                $displayStatus = $capacity->displayStatus($center->operating_status, $center->occupancy_people, $center->capacity);
                $tone = $displayStatus === 'Active' ? 'success' : ($displayStatus === 'Near capacity' ? 'warning' : 'danger');
            @endphp
            <article class="ui-card p-5 {{ $selected?->id === $center->id ? 'ring-2 ring-primary' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="font-heading text-lg font-bold">{{ $center->name }}</h2><p class="mt-1 text-xs text-muted">{{ $center->address }} · {{ $center->barangay->name }}</p></div><x-ui.pill :tone="$tone">{{ $displayStatus }}</x-ui.pill></div>
                <p class="mt-4 text-sm"><strong>{{ $capacity->freeSpaces($center->occupancy_people, $center->capacity) }}</strong> spaces available · {{ number_format($capacity->occupancyPercent($center->occupancy_people, $center->capacity)) }}% occupied</p>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full bg-primary" style="width: {{ min($capacity->occupancyPercent($center->occupancy_people, $center->capacity), 100) }}%"></div></div>
                <p class="mt-3 text-xs text-muted">{{ $center->services->pluck('label')->join(' · ') }}</p>
                <a href="{{ request()->fullUrlWithQuery(['selected' => $center->ulid]) }}" class="mt-4 inline-block text-xs font-bold text-primary">{{ $selected?->id === $center->id ? 'Selected · see details' : 'View center details →' }}</a>
            </article>
        @empty
            <div class="ui-card p-6 text-sm text-muted">No centers match these filters.</div>
        @endforelse
        {{ $centers->links() }}
    </section>
    <aside aria-label="Selected center details" class="ui-card h-fit p-5">
        @if($selected)
            @php
                $displayStatus = $capacity->displayStatus($selected->operating_status, $selected->occupancy_people, $selected->capacity);
            @endphp
            <p class="text-[10px] font-bold uppercase tracking-wide text-primary">Selected center</p><h2 class="font-heading mt-2 text-xl font-bold">{{ $selected->name }}</h2>
            <p class="mt-3 text-sm font-semibold">{{ $displayStatus }} · {{ $capacity->freeSpaces($selected->occupancy_people, $selected->capacity) }} spaces available</p>
            <dl class="mt-5 grid gap-3 text-sm"><div><dt class="text-xs text-muted">Address</dt><dd>{{ $selected->address }}</dd></div><div><dt class="text-xs text-muted">Barangay</dt><dd>{{ $selected->barangay->name }}</dd></div><div><dt class="text-xs text-muted">Services</dt><dd>{{ $selected->services->pluck('label')->join(', ') }}</dd></div>@if($selected->access_note)<div><dt class="text-xs text-muted">Access note</dt><dd>{{ $selected->access_note }}</dd></div>@endif @if($selected->lead_name)<div><dt class="text-xs text-muted">Center lead</dt><dd>{{ $selected->lead_name }} @if($selected->lead_mobile)<a href="tel:{{ $selected->lead_mobile }}" class="text-primary underline">{{ $selected->lead_mobile }}</a>@endif</dd></div>@endif</dl>
            <p class="mt-5 text-xs text-muted">Updated {{ $selected->verified_at?->timezone(config('ligtas.timezone'))->format('M j, Y g:i A') ?? 'pending verification' }}.</p>
        @else
            <p class="text-sm text-muted">Select a center to see its details.</p>
        @endif
    </aside>
</div>
