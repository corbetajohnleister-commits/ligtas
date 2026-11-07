<x-layouts.app :role="$role->value" title="Evacuation centers">
    <p class="text-[10px] font-bold uppercase tracking-wide text-primary">Center operations</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Evacuation centers</h1><p class="mt-2 text-sm text-muted">Current capacity and verified status across your assigned scope.</p>
    @if(session('status'))<p role="status" class="mt-5 rounded-lg border border-success bg-white p-3 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 rounded-lg border border-danger bg-white p-3 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <section aria-label="Center totals" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="ui-card p-5"><p class="text-xs text-muted">Assigned centers</p><strong class="font-heading mt-2 block text-3xl">{{ $totals->centers }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Total capacity</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($totals->capacity) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Current evacuees</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($totals->people) }}</strong><p class="mt-1 text-xs text-muted">{{ $totals->households }} households</p></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Available spaces</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($capacity->freeSpaces((int) $totals->people, (int) $totals->capacity)) }}</strong></div>
    </section>
    <form method="GET" action="{{ $role->value === 'barangay_admin' ? route('barangay.centers.index') : route('municipal.centers.index') }}" class="ui-card mt-6 flex flex-wrap items-end gap-4 p-4">
        <label class="min-w-52 flex-1 text-xs font-bold">Search by name<input name="q" value="{{ $search }}" class="auth-input mt-2 !pr-3"></label>
        <label class="min-w-44 text-xs font-bold">Status<select name="status" class="auth-input mt-2 !pr-3">@foreach(['all' => 'All statuses', 'active' => 'Active', 'near' => 'Near capacity', 'full' => 'Full', 'closed' => 'Closed', 'standby' => 'Standby'] as $value => $label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select></label>
        <button type="submit" class="ui-button ui-button-primary">Apply filters</button>
    </form>
    <div class="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(300px,0.7fr)]">
        <section class="ui-card h-fit overflow-hidden"><div class="border-b p-5"><h2 class="font-heading text-xl font-bold">Center directory</h2><p class="mt-1 text-xs text-muted">{{ $centers->total() }} centers match the current filters.</p></div>
            <div class="overflow-x-auto"><table class="w-full min-w-[650px] text-left text-sm"><thead class="bg-slate-50 text-muted"><tr><th class="p-3">Center</th><th class="p-3">Households</th><th class="p-3">Occupancy</th><th class="p-3">Capacity</th><th class="p-3">Status</th><th class="p-3">Action</th></tr></thead><tbody>
                @forelse($centers as $center)
                    <tr class="border-t"><td class="p-3 font-semibold">{{ $center->name }}<br><span class="text-xs font-normal text-muted">{{ $center->barangay->name }}</span></td><td class="p-3">{{ $center->occupancy_households }}</td><td class="p-3">{{ $center->occupancy_people }} · {{ number_format($capacity->occupancyPercent($center->occupancy_people, $center->capacity)) }}%</td><td class="p-3">{{ $center->capacity }}</td><td class="p-3">{{ $capacity->displayStatus($center->operating_status, $center->occupancy_people, $center->capacity) }}</td><td class="p-3"><a href="{{ request()->fullUrlWithQuery(['selected' => $center->ulid]) }}" class="font-semibold text-primary underline">Select</a></td></tr>
                @empty<tr><td colspan="6" class="p-5 text-center text-muted">No centers match these filters.</td></tr>@endforelse
            </tbody></table></div><div class="p-4">{{ $centers->links() }}</div>
        </section>
        <aside class="ui-card h-fit p-5" aria-label="Selected center">
            @if($selected)
                <p class="text-[10px] font-bold uppercase tracking-wide text-primary">Selected center</p><h2 class="font-heading mt-2 text-xl font-bold">{{ $selected->name }}</h2><p class="mt-2 text-sm text-muted">{{ $selected->barangay->name }} · {{ $selected->address }}</p>
                <p class="mt-5 text-sm">{{ $selected->occupancy_people }} people in {{ $selected->occupancy_households }} households · {{ $capacity->freeSpaces($selected->occupancy_people, $selected->capacity) }} spaces available</p>
                <p class="mt-3 text-xs text-muted">Services: {{ $selected->services->pluck('label')->join(', ') }}</p>
                @if($role->value === 'barangay_admin')
                    <form method="POST" action="{{ route('barangay.centers.update', $selected) }}" class="mt-6 grid gap-4">@csrf<input type="hidden" name="version" value="{{ $selected->version }}">
                        <label class="text-xs font-bold">Operating status<select name="operating_status" class="auth-input mt-2 !pr-3">@foreach(['active' => 'Active', 'closed' => 'Closed', 'standby' => 'Standby'] as $value => $label)<option value="{{ $value }}" @selected(old('operating_status', $selected->operating_status->value) === $value)>{{ $label }}</option>@endforeach</select></label>
                        <label class="text-xs font-bold">Verified capacity<input name="capacity" type="number" min="{{ $selected->occupancy_people }}" value="{{ old('capacity', $selected->capacity) }}" required class="auth-input mt-2 !pr-3"></label>
                        <fieldset><legend class="text-xs font-bold">Available services</legend><div class="mt-2 grid gap-2 sm:grid-cols-2">@foreach($services as $service)<label class="flex items-center gap-2 text-xs"><input type="checkbox" name="services[]" value="{{ $service->id }}" @checked(in_array($service->id, old('services', $selected->services->pluck('id')->all())))>{{ $service->label }}</label>@endforeach</div></fieldset>
                        <label class="text-xs font-bold">Access / operational note<textarea name="access_note" maxlength="2000" class="auth-input mt-2 !pr-3">{{ old('access_note', $selected->access_note) }}</textarea></label>
                        <button type="submit" class="ui-button ui-button-primary">Save local center update</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('municipal.centers.assign', $selected) }}" class="mt-6 grid gap-4 border-t pt-5">@csrf<input type="hidden" name="version" value="{{ $selected->version }}">
                        <h3 class="font-heading font-bold">Manage assignment</h3>
                        <label class="text-xs font-bold">Assigned barangay<select name="barangay_id" class="auth-input mt-2 !pr-3">@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected($selected->barangay_id === $barangay->id)>{{ $barangay->name }}</option>@endforeach</select></label>
                        <label class="text-xs font-bold">Verified capacity<input name="capacity" type="number" min="{{ $selected->occupancy_people }}" value="{{ $selected->capacity }}" required class="auth-input mt-2 !pr-3"></label>
                        <label class="text-xs font-bold">Municipal status<select name="operating_status" class="auth-input mt-2 !pr-3">@foreach(['active' => 'Active', 'closed' => 'Closed', 'standby' => 'Standby'] as $value => $label)<option value="{{ $value }}" @selected($selected->operating_status->value === $value)>{{ $label }}</option>@endforeach</select></label>
                        <button type="submit" class="ui-button ui-button-primary">Save center assignment</button>
                    </form>
                @endif
            @else<p class="text-sm text-muted">Select a center to see its details.</p>@endif
        </aside>
    </div>
    <section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Create evacuation center</h2>
        <form method="POST" action="{{ $role->value === 'barangay_admin' ? route('barangay.centers.store') : route('municipal.centers.store') }}" class="mt-4 grid gap-4 md:grid-cols-2">@csrf
            <label class="text-xs font-bold">Center name<input name="name" required maxlength="150" class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Address<input name="address" required maxlength="255" class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Purok<input name="purok" maxlength="100" class="auth-input mt-2 !pr-3"></label>
            @if($role->value === 'municipal_admin')<label class="text-xs font-bold">Barangay<select name="barangay_id" required class="auth-input mt-2 !pr-3"><option value="">Select barangay</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}">{{ $barangay->name }}</option>@endforeach</select></label>@endif
            <label class="text-xs font-bold">Capacity<input name="capacity" type="number" min="1" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Status<select name="operating_status" class="auth-input mt-2 !pr-3"><option value="active">Active</option><option value="standby">Standby</option><option value="closed">Closed</option></select></label>
            <fieldset class="md:col-span-2"><legend class="text-xs font-bold">Services</legend><div class="mt-2 flex flex-wrap gap-3">@foreach($services as $service)<label class="flex items-center gap-2 text-xs"><input type="checkbox" name="services[]" value="{{ $service->id }}">{{ $service->label }}</label>@endforeach</div></fieldset>
            <button type="submit" class="ui-button ui-button-primary">Create center</button>
        </form>
    </section>
</x-layouts.app>
