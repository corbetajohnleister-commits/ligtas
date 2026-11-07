<x-layouts.app role="barangay_admin" title="Resources">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Local logistics</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Resources</h1>
    <p class="mt-2 text-sm text-muted">Record resource items, receipts, and distributions for your barangay.</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Add resource item</h2>
        <form method="POST" action="{{ route('barangay.resources.store') }}" class="mt-4 grid gap-3 md:grid-cols-5">@csrf
            <label class="text-xs font-bold">Name<input name="name" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Category<select name="category" required class="auth-input mt-2 !pr-3">@foreach(['water', 'food', 'shelter', 'medical', 'sanitation'] as $category)<option value="{{ $category }}">{{ ucfirst($category) }}</option>@endforeach</select></label>
            <label class="text-xs font-bold">Unit<input name="unit" required placeholder="packs, cases..." class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Minimum<input name="minimum_quantity" type="number" min="0" value="0" required class="auth-input mt-2 !pr-3"></label>
            <button type="submit" class="ui-button ui-button-primary self-end">Add item</button>
        </form>
    </section>
    <section class="mt-6 grid gap-4"><h2 class="font-heading text-xl font-bold">Local stock</h2>
        @forelse($items as $item)<article class="ui-card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="font-heading text-lg font-bold">{{ $item->name }}</h3><p class="mt-1 text-xs text-muted">{{ ucfirst($item->category) }} &middot; {{ $item->unit }}</p></div><div class="text-right"><strong class="font-heading text-2xl">{{ number_format($item->quantity) }}</strong><p class="text-xs {{ $item->quantity <= $item->minimum_quantity ? 'text-danger' : 'text-muted' }}">Minimum {{ $item->minimum_quantity }}</p></div></div>
            <form method="POST" action="{{ route('barangay.resources.transact', $item) }}" class="mt-4 grid gap-3 border-t pt-4 md:grid-cols-4">@csrf
                <label class="text-xs font-bold">Action<select name="type" class="auth-input mt-2 !pr-3"><option value="receipt">Receive</option><option value="distribution">Distribute</option></select></label>
                <label class="text-xs font-bold">Quantity<input name="quantity" type="number" min="1" required class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Note<input name="note" minlength="3" required class="auth-input mt-2 !pr-3"></label>
                <button type="submit" class="ui-button ui-button-primary self-end">Record transaction</button>
            </form>
            @if($item->transactions->isNotEmpty())<p class="mt-4 text-xs text-muted">Recent: @foreach($item->transactions as $transaction){{ ucfirst($transaction->type) }} {{ $transaction->quantity }} on {{ $transaction->created_at->format('M j') }}@if(!$loop->last), @endif @endforeach</p>@endif
        </article>@empty<div class="ui-card p-5 text-sm text-muted">No resource items have been recorded yet.</div>@endforelse
        {{ $items->links() }}
    </section>
</x-layouts.app>
