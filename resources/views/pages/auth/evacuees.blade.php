<x-layouts.app :role="$role->value" title="Evacuees">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Evacuation operations</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Evacuees</h1>
    <p class="mt-2 text-sm text-muted">{{ $role->value === 'barangay_admin' ? 'Households checked in to your assigned centers.' : 'Municipality roster with minimum necessary household information.' }}</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="ui-card p-5"><p class="text-xs text-muted">Checked-in people</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($people) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Households</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($centers->sum('occupancy_households')) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Children</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($children) }}</strong></div>
        <div class="ui-card p-5"><p class="text-xs text-muted">Support needs</p><strong class="font-heading mt-2 block text-3xl">{{ number_format($support) }}</strong><p class="mt-1 text-xs text-muted">Restricted to care coordination</p></div>
    </div>
    <form method="GET" action="{{ $role->value === 'barangay_admin' ? route('barangay.evacuees.index') : route('municipal.evacuees.index') }}" class="ui-card mt-6 flex flex-wrap items-end gap-3 p-4">
        <label class="min-w-48 flex-1 text-xs font-bold">Search household or reference<input name="q" value="{{ $search }}" class="auth-input mt-2 !pr-3"></label>
        <label class="text-xs font-bold">Center<select name="center" class="auth-input mt-2 !pr-3"><option value="">All centers</option>@foreach($centers as $center)<option value="{{ $center->id }}" @selected(request('center') == $center->id)>{{ $center->name }}</option>@endforeach</select></label>
        <label class="text-xs font-bold">Status<select name="state" class="auth-input mt-2 !pr-3"><option value="active" @selected($state === 'active')>Checked in</option><option value="checked_out" @selected($state === 'checked_out')>Checked out</option><option value="transferred" @selected($state === 'transferred')>Transferred</option><option value="all" @selected($state === 'all')>All</option></select></label>
        <button class="ui-button ui-button-primary" type="submit">Apply filters</button>
    </form>
    <div class="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(300px,0.65fr)]">
        <section class="ui-card overflow-hidden"><div class="border-b p-5"><h2 class="font-heading text-xl font-bold">Household roster</h2><p class="mt-1 text-xs text-muted">{{ $checkins->total() }} records match.</p></div>
            <div class="overflow-x-auto"><table class="w-full min-w-[650px] text-left text-sm"><thead class="bg-slate-50 text-muted"><tr><th class="p-3">Household</th><th class="p-3">Barangay</th><th class="p-3">People</th><th class="p-3">Center</th><th class="p-3">Status</th><th class="p-3">Action</th></tr></thead><tbody>
                @forelse($checkins as $checkin)<tr class="border-t"><td class="p-3 font-semibold">{{ $checkin->household->reference }}<br><span class="text-xs font-normal text-muted">{{ $checkin->household->members->firstWhere('is_head', true)?->full_name }}</span></td><td class="p-3">{{ $checkin->household->barangay->name }}</td><td class="p-3">{{ $checkin->members->count() }}</td><td class="p-3">{{ $checkin->center->name }}</td><td class="p-3">{{ match ($checkin->state->value) { 'active' => 'Checked in', 'transferred' => 'Transferred', default => 'Checked out' } }}</td><td class="p-3"><a class="font-semibold text-primary underline" href="{{ request()->fullUrlWithQuery(['selected' => $checkin->ulid]) }}">Select</a></td></tr>
                @empty<tr><td colspan="6" class="p-5 text-center text-muted">No households match these filters.</td></tr>@endforelse
            </tbody></table></div><div class="p-4">{{ $checkins->links() }}</div>
        </section>
        <aside class="ui-card h-fit p-5"><h2 class="font-heading text-xl font-bold">Selected household</h2>
            @if($selected)
                <p class="mt-4 font-semibold">{{ $selected->household->reference }}</p><p class="mt-1 text-sm text-muted">{{ $selected->household->barangay->name }} &middot; {{ $selected->center->name }}</p>
                <p class="mt-4 text-sm">{{ $selected->members->count() }} people checked in {{ $selected->checked_in_at->format('M j, Y g:i A') }}.</p>
                @if($role->value === 'barangay_admin')
                    <ul class="mt-4 list-inside list-disc text-sm">@foreach($selected->household->members as $member)<li>{{ $member->full_name }} ({{ $member->age ?? 'age unknown' }})</li>@endforeach</ul>
                    @if($selected->state->value === 'active')<form method="POST" action="{{ route('barangay.evacuees.checkout', $selected) }}" class="mt-5 grid gap-3 border-t pt-5">@csrf
                        <label class="text-xs font-bold">Check-out reason<input name="reason" required minlength="5" class="auth-input mt-2 !pr-3"></label>
                        <label class="text-xs font-bold">Destination<input name="destination" class="auth-input mt-2 !pr-3"></label>
                        <button type="submit" class="ui-button ui-button-primary">Confirm check-out</button>
                    </form>@endif
                @else
                    <p class="mt-4 text-xs text-muted">Detailed contact and support notes remain with the local barangay team.</p>
                    @if($selected->state->value === 'active')<form method="POST" action="{{ route('municipal.transfers.request', $selected) }}" class="mt-5 grid gap-3 border-t pt-5">@csrf
                        <h3 class="font-heading font-bold">Request center transfer</h3>
                        <label class="text-xs font-bold">Receiving center<select name="destination_id" required class="auth-input mt-2 !pr-3"><option value="">Select center</option>@foreach($centers->filter(fn ($item) => $item->id !== $selected->center->id && $item->operating_status->value === 'active' && $item->capacity - $item->occupancy_people >= $selected->members->count()) as $center)<option value="{{ $center->id }}">{{ $center->name }} ({{ $center->capacity - $center->occupancy_people }} free)</option>@endforeach</select></label>
                        <label class="text-xs font-bold">Reason<input name="reason" required minlength="5" maxlength="2000" class="auth-input mt-2 !pr-3"></label>
                        <button type="submit" class="ui-button ui-button-primary">Request transfer confirmation</button>
                    </form>@endif
                @endif
            @else<p class="mt-4 text-sm text-muted">Select a household from the roster.</p>@endif
        </aside>
    </div>
    @if($pendingTransfers->isNotEmpty())<section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Pending transfers</h2><div class="mt-4 grid gap-3">
        @foreach($pendingTransfers as $transfer)<article class="rounded-lg border p-4"><p class="text-sm font-semibold">{{ $transfer->household->reference }}: {{ $transfer->fromCenter->name }} &rarr; {{ $transfer->toCenter->name }}</p><p class="mt-1 text-xs text-muted">{{ $transfer->reason }}</p>
            <p class="mt-2 text-xs">Departure: {{ $transfer->departure_confirmed_at ? 'confirmed' : 'waiting' }} &middot; Arrival: {{ $transfer->arrival_confirmed_at ? 'confirmed' : 'waiting' }}</p>
            @if($role->value === 'barangay_admin')
                @if(auth()->user()->barangay_id === $transfer->fromCenter->barangay_id && !$transfer->departure_confirmed_at)<form method="POST" action="{{ route('barangay.transfers.confirm', $transfer) }}" class="mt-3">@csrf<input type="hidden" name="stage" value="departure"><button type="submit" class="ui-button ui-button-primary">Confirm departure</button></form>@endif
                @if(auth()->user()->barangay_id === $transfer->toCenter->barangay_id && !$transfer->arrival_confirmed_at)<form method="POST" action="{{ route('barangay.transfers.confirm', $transfer) }}" class="mt-3">@csrf<input type="hidden" name="stage" value="arrival"><button type="submit" class="ui-button ui-button-primary">Confirm arrival</button></form>@endif
            @endif
        </article>@endforeach
    </div></section>@endif
    @if($role->value === 'barangay_admin')
        <section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Register local household</h2><p class="mt-1 text-sm text-muted">Register everyone arriving with the household and check them into an open local center.</p>
            <form method="POST" action="{{ route('barangay.evacuees.register') }}" x-data="{ members: [], nextId: 0 }" class="mt-4 grid gap-3 md:grid-cols-2">@csrf
                <label class="text-xs font-bold">Head name<input name="head_name" required class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Age<input name="age" type="number" min="0" max="125" class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Address<input name="address" required class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Purok<input name="purok" class="auth-input mt-2 !pr-3"></label>
                <div class="md:col-span-2"><div class="flex items-center justify-between gap-3"><h3 class="font-heading font-bold">Additional members</h3><button type="button" class="text-sm font-semibold text-primary underline" x-on:click="members.push(nextId++)">Add member</button></div>
                    <template x-for="id in members" :key="id"><div class="mt-3 grid gap-3 rounded-lg border p-3 md:grid-cols-4">
                        <label class="text-xs font-bold">Full name<input :name="`additional_members[${id}][full_name]`" required class="auth-input mt-2 !pr-3"></label>
                        <label class="text-xs font-bold">Age<input :name="`additional_members[${id}][age]`" type="number" min="0" max="125" class="auth-input mt-2 !pr-3"></label>
                        <label class="text-xs font-bold">Relationship<input :name="`additional_members[${id}][relation]`" required class="auth-input mt-2 !pr-3"></label>
                        <label class="text-xs font-bold">Support need<select :name="`additional_members[${id}][support_flag]`" class="auth-input mt-2 !pr-3"><option value="">None</option><option value="child_supervision">Child supervision</option><option value="senior">Senior care</option><option value="mobility_aid">Mobility aid</option><option value="medication">Medication</option><option value="infant_care">Infant care</option></select></label>
                        <button type="button" class="text-xs font-semibold text-danger underline md:col-span-4" x-on:click="members = members.filter(member => member !== id)">Remove member</button>
                    </div></template>
                </div>
                <label class="text-xs font-bold">Assigned center<select name="center_id" required class="auth-input mt-2 !pr-3"><option value="">Select open center</option>@foreach($centers->filter(fn ($item) => $item->operating_status->value === 'active') as $center)<option value="{{ $center->id }}">{{ $center->name }} ({{ max(0, $center->capacity - $center->occupancy_people) }} free)</option>@endforeach</select></label>
                <button type="submit" class="ui-button ui-button-primary self-end">Register and check in</button>
            </form>
        </section>
    @endif
</x-layouts.app>
