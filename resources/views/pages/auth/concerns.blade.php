<x-layouts.app role="resident" title="Report concern">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Local support</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Report concern</h1>
    <p class="mt-2 text-sm text-muted">Send a safety concern to your barangay response team and track its status here.</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <div class="mt-6 grid gap-5 xl:grid-cols-2">
        <section class="ui-card h-fit p-5"><h2 class="font-heading text-xl font-bold">New concern</h2>
            <form method="POST" action="{{ route('resident.concerns.store') }}" class="mt-5 grid gap-4">@csrf
                <label class="text-xs font-bold">Category<select name="category" required class="auth-input mt-2 !pr-3">@foreach(['flooding' => 'Flooding', 'road_access' => 'Road access', 'medical' => 'Medical', 'evacuation' => 'Evacuation', 'supplies' => 'Supplies', 'other' => 'Other'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                <label class="text-xs font-bold">Location<input name="location" value="{{ old('location') }}" required maxlength="255" class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">What happened?<textarea name="description" required minlength="10" maxlength="5000" rows="6" class="auth-input mt-2 !pr-3">{{ old('description') }}</textarea></label>
                <label class="text-xs font-bold">Priority<select name="priority" class="auth-input mt-2 !pr-3"><option value="normal">Normal</option><option value="high">High</option></select></label>
                <button type="submit" class="ui-button ui-button-primary">Submit concern</button>
            </form>
        </section>
        <section class="grid h-fit gap-4"><h2 class="font-heading text-xl font-bold">My reports</h2>
            @forelse($concerns as $concern)<article class="ui-card p-5"><div class="flex justify-between gap-3"><strong>{{ $concern->reference }}</strong><span class="text-xs font-bold uppercase text-primary">{{ str_replace('_', ' ', $concern->status) }}</span></div><p class="mt-2 text-sm font-semibold">{{ ucfirst(str_replace('_', ' ', $concern->category)) }} &middot; {{ $concern->location }}</p><p class="mt-2 whitespace-pre-line text-sm">{{ $concern->description }}</p><p class="mt-3 text-xs text-muted">Submitted {{ $concern->submitted_at->format('M j, Y g:i A') }}</p></article>
            @empty<div class="ui-card p-5 text-sm text-muted">You have not submitted a concern yet.</div>@endforelse
            {{ $concerns->links() }}
        </section>
    </div>
</x-layouts.app>
