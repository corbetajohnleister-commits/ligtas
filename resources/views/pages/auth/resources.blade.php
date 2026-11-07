<x-layouts.app role="barangay_admin" title="Resources">
    <p class="text-xs font-bold uppercase tracking-wide text-primary">Local logistics</p><h1 class="font-heading mt-2 text-3xl font-extrabold">Resources</h1>
    <p class="mt-2 text-sm text-muted">Record resource items, receipts, and distributions for your barangay.</p>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mt-5 text-sm text-danger">{{ $errors->first() }}</p>@endif
    <section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Add resource item</h2>
        <form method="POST" action="{{ route('barangay.resources.store') }}" class="mt-4 grid gap-3 md:grid-cols-6">@csrf
            <label class="text-xs font-bold">Name<input name="name" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Category<select name="category" required class="auth-input mt-2 !pr-3">@foreach(['water', 'food', 'shelter', 'medical', 'sanitation'] as $category)<option value="{{ $category }}">{{ ucfirst($category) }}</option>@endforeach</select></label>
            <label class="text-xs font-bold">Unit<input name="unit" required placeholder="packs, cases..." class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Target<input name="target_quantity" type="number" min="0" value="0" required class="auth-input mt-2 !pr-3"></label>
            <label class="text-xs font-bold">Minimum<input name="minimum_quantity" type="number" min="0" value="0" required class="auth-input mt-2 !pr-3"></label>
            <button type="submit" class="ui-button ui-button-primary self-end">Add item</button>
        </form>
    </section>
    <section class="mt-6 grid gap-4"><h2 class="font-heading text-xl font-bold">Local stock</h2>
        @forelse($items as $item)<article class="ui-card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="font-heading text-lg font-bold">{{ $item->name }}</h3><p class="mt-1 text-xs text-muted">{{ ucfirst($item->category) }} &middot; {{ $item->unit }}</p></div><div class="text-right"><strong class="font-heading text-2xl">{{ number_format($item->quantity) }}</strong><p class="text-xs text-muted">Target {{ $item->target_quantity }} &middot; Minimum {{ $item->minimum_quantity }}</p><p class="mt-1 text-xs font-bold {{ $stockStatus->label($item->quantity, $item->target_quantity, $item->minimum_quantity) === 'Critical' ? 'text-danger' : 'text-primary' }}">{{ $stockStatus->label($item->quantity, $item->target_quantity, $item->minimum_quantity) }}</p></div></div>
            <form method="POST" action="{{ route('barangay.resources.transact', $item) }}" class="mt-4 grid gap-3 border-t pt-4 md:grid-cols-4">@csrf
                <label class="text-xs font-bold">Action<select name="type" class="auth-input mt-2 !pr-3"><option value="receipt">Receive</option><option value="distribution">Distribute</option></select></label>
                <label class="text-xs font-bold">Quantity<input name="quantity" type="number" min="1" required class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Note<input name="note" minlength="3" required class="auth-input mt-2 !pr-3"></label>
                <button type="submit" class="ui-button ui-button-primary self-end">Record transaction</button>
            </form>
            <form method="POST" action="{{ route('barangay.supply-requests.store', $item) }}" class="mt-4 grid gap-3 border-t pt-4 md:grid-cols-4">@csrf
                <label class="text-xs font-bold">Request quantity<input name="quantity" type="number" min="1" required class="auth-input mt-2 !pr-3"></label>
                <label class="text-xs font-bold">Priority<select name="priority" class="auth-input mt-2 !pr-3"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></label>
                <label class="text-xs font-bold">Reason<input name="reason" minlength="10" required class="auth-input mt-2 !pr-3"></label>
                <button type="submit" class="ui-button ui-button-primary self-end">Request municipal supplies</button>
            </form>
            @if($item->transactions->isNotEmpty())<p class="mt-4 text-xs text-muted">Recent: @foreach($item->transactions as $transaction){{ ucfirst($transaction->type) }} {{ $transaction->quantity }} on {{ $transaction->created_at->format('M j') }}@if(!$loop->last), @endif @endforeach</p>@endif
        </article>@empty<div class="ui-card p-5 text-sm text-muted">No resource items have been recorded yet.</div>@endforelse
        {{ $items->links() }}
    </section>
    <section class="ui-card mt-6 p-5"><h2 class="font-heading text-xl font-bold">Supply requests</h2><div class="mt-4 grid gap-3">
        @forelse($supplyRequests as $supplyRequest)<article class="rounded-lg border p-4"><div class="flex flex-wrap justify-between gap-3"><p class="text-sm font-semibold">{{ $supplyRequest->reference }} &middot; {{ $supplyRequest->item->name }} &middot; {{ $supplyRequest->quantity }} {{ $supplyRequest->item->unit }}</p><span class="text-xs font-bold uppercase text-primary">{{ $supplyRequest->status }}</span></div><p class="mt-2 text-xs text-muted">{{ $supplyRequest->reason }}</p>
            @if($supplyRequest->status === 'dispatched')<form method="POST" action="{{ route('barangay.supply-requests.fulfill', $supplyRequest) }}" class="mt-3">@csrf<button type="submit" class="ui-button ui-button-primary">Confirm supplies received</button></form>@endif
        </article>@empty<p class="text-sm text-muted">No supply requests have been filed.</p>@endforelse
    </div></section>
</x-layouts.app>
