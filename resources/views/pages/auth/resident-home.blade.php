<x-layouts.app role="resident" title="Home">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Personal safety</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Welcome home</h1>
    <p class="mt-2 text-sm text-muted">Your household in {{ $household->barangay->name }} and nearby recorded evacuation centers.</p>
    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="ui-card p-5"><p class="text-xs font-bold uppercase text-primary">My household</p><h2 class="font-heading mt-2 text-xl font-bold">{{ $household->reference }}</h2>
            <p class="mt-3 text-sm">{{ $household->members->count() }} members &middot; {{ $household->address }}</p>
            @php $active = $household->checkins->first(fn ($checkin) => $checkin->state->value === 'active'); @endphp
            <p class="mt-2 text-sm">{{ $active ? 'Currently checked in at '.$active->center->name : 'No active center check-in recorded.' }}</p>
            <a href="{{ route('resident.household.show') }}" class="ui-button ui-button-primary mt-5">Manage my household</a>
        </section>
        <section class="ui-card p-5"><p class="text-xs font-bold uppercase text-primary">Local centers</p><h2 class="font-heading mt-2 text-xl font-bold">{{ $centers->count() }} in {{ $household->barangay->name }}</h2>
            <ul class="mt-4 grid gap-3 text-sm">@forelse($centers as $center)<li class="flex justify-between gap-3 border-b pb-2"><span>{{ $center->name }}</span><strong>{{ max(0, $center->capacity - $center->occupancy_people) }} free</strong></li>@empty<li>No centers have been recorded for this barangay yet.</li>@endforelse</ul>
            <a href="{{ route('resident.centers.index') }}" class="ui-button ui-button-primary mt-5">Find centers</a>
        </section>
    </div>
</x-layouts.app>
