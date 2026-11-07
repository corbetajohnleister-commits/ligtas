<x-layouts.app role="resident" title="My household">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Resident safety</p>
    <h1 class="font-heading mt-2 text-3xl font-extrabold">My household</h1>
    <p class="mt-2 text-sm text-muted">{{ $household->reference }} &middot; {{ $household->barangay->name }}. Only you and authorized local responders can manage these details.</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <div class="mt-6 grid gap-5 xl:grid-cols-2">
        <section class="ui-card p-5"><h2 class="font-heading text-xl font-bold">Household details</h2>
            <form method="POST" action="{{ route('resident.household.update') }}" class="mt-5 grid gap-4">@csrf
                <label class="text-xs font-bold">Home address<input name="address" value="{{ old('address', $household->address) }}" required maxlength="500" class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Purok<input name="purok" value="{{ old('purok', $household->purok) }}" maxlength="100" class="auth-input mt-2 !pr-3"></label>
                <h3 class="font-heading font-bold">Emergency contact</h3>
                <label class="text-xs font-bold">Name<input name="emergency_contact_name" value="{{ old('emergency_contact_name', $household->emergency_contact_name) }}" class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Relationship<input name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $household->emergency_contact_relationship) }}" class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Mobile<input name="emergency_contact_mobile" value="{{ old('emergency_contact_mobile', $household->emergency_contact_mobile) }}" class="auth-input mt-2 !pr-3"></label>
                <button class="ui-button ui-button-primary" type="submit">Save household details</button>
            </form>
        </section>
        <section class="ui-card p-5"><h2 class="font-heading text-xl font-bold">Current evacuation</h2>
            @php $active = $household->checkins->first(fn ($checkin) => $checkin->state->value === 'active'); @endphp
            @if($active)<p class="mt-4 text-sm">Checked in at <strong>{{ $active->center->name }}</strong> on {{ $active->checked_in_at->format('M j, Y g:i A') }}.</p>
            @else<p class="mt-4 text-sm text-muted">No active center check-in is recorded for your household.</p>@endif
            <a href="{{ route('resident.centers.index') }}" class="ui-button ui-button-primary mt-5">Find evacuation centers</a>
        </section>
    </div>
    <section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Members</h2>
        <div class="mt-4 grid gap-3 md:grid-cols-2">@foreach($household->members as $member)
            <form method="POST" action="{{ route('resident.household.members.update', $member) }}" class="rounded-lg border p-4">@csrf
                <p class="mb-3 text-xs font-bold text-primary">{{ $member->is_head ? 'Household head' : 'Household member' }}</p>
                <div class="grid gap-3"><label class="text-xs font-bold">Full name<input name="full_name" value="{{ $member->full_name }}" required class="auth-input mt-1 !pr-3"></label>
                    <label class="text-xs font-bold">Age<input name="age" type="number" min="0" max="125" value="{{ $member->age }}" class="auth-input mt-1 !pr-3"></label>
                    <label class="text-xs font-bold">Relationship<input name="relation" value="{{ $member->relation }}" required class="auth-input mt-1 !pr-3"></label>
                    <label class="text-xs font-bold">Primary support need<select name="support_flag" class="auth-input mt-1 !pr-3"><option value="">None</option>@foreach(['child_supervision' => 'Child supervision', 'senior' => 'Senior care', 'mobility_aid' => 'Mobility aid', 'medication' => 'Medication', 'infant_care' => 'Infant care'] as $flag => $label)<option value="{{ $flag }}" @selected(in_array($flag, $member->support_flags ?? []))>{{ $label }}</option>@endforeach</select></label>
                    <button type="submit" class="ui-button ui-button-primary">Save member</button></div>
            </form>@endforeach</div>
        <form method="POST" action="{{ route('resident.household.members.store') }}" class="mt-6 grid gap-3 border-t pt-5 md:grid-cols-4">@csrf
            <label class="text-xs font-bold">New member<input name="full_name" required placeholder="Full name" class="auth-input mt-1 !pr-3"></label>
            <label class="text-xs font-bold">Age<input name="age" type="number" min="0" max="125" class="auth-input mt-1 !pr-3"></label>
            <label class="text-xs font-bold">Relationship<input name="relation" required placeholder="Child, parent, relative..." class="auth-input mt-1 !pr-3"></label>
            <button type="submit" class="ui-button ui-button-primary self-end">Add member</button>
        </form>
    </section>
</x-layouts.app>
