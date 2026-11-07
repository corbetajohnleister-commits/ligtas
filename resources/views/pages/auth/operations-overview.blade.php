<x-layouts.app :role="$role->value" :title="$section === 'dashboard' ? 'Dashboard' : ($section === 'map' ? 'Live map' : 'Reports')">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">{{ $role->value === 'barangay_admin' ? 'Barangay operations' : 'Municipal coordination' }}</p>
    <h1 class="font-heading mt-2 text-3xl font-extrabold">{{ $section === 'dashboard' ? 'Dashboard' : ($section === 'map' ? 'Live map' : 'Reports') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ $section === 'map' ? 'Center locations and current occupancy. Map markers appear when verified coordinates are recorded.' : 'Live figures from centers in your assigned scope.' }}</p>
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
    @if($section === 'dashboard')<div class="mt-6 flex flex-wrap gap-3"><a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.evacuees.index') : route('municipal.evacuees.index') }}">View evacuees</a><a class="ui-button ui-button-primary" href="{{ $role->value === 'barangay_admin' ? route('barangay.reports.index') : route('municipal.reports.index') }}">View reports</a></div>@endif
</x-layouts.app>
