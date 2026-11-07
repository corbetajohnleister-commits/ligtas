<x-layouts.app role="resident" title="Alert details">
    <a href="{{ route('resident.alerts.index') }}" class="text-sm font-semibold text-primary underline">Back to alerts</a>
    @if(session('status'))<p role="status" class="ui-card mt-5 p-4 text-sm">{{ session('status') }}</p>@endif
    <article class="ui-card mt-5 max-w-3xl p-6"><p class="text-xs font-bold uppercase text-primary">{{ $alert->severity }} alert</p>
        <h1 class="font-heading mt-2 text-3xl font-extrabold">{{ $alert->title }}</h1>
        <p class="mt-3 text-xs text-muted">{{ $alert->barangay?->name ?? 'Municipality-wide' }} &middot; Published {{ $alert->published_at?->format('M j, Y g:i A') }}</p>
        <p class="mt-6 whitespace-pre-line text-sm leading-7">{{ $alert->body }}</p>
        @if($alert->expires_at)<p class="mt-5 text-xs text-muted">Valid until {{ $alert->expires_at->format('M j, Y g:i A') }}</p>@endif
        @if($receipt->acknowledged_at)<p class="mt-6 text-sm font-semibold text-primary">Acknowledged {{ $receipt->acknowledged_at->format('M j, Y g:i A') }}</p>
        @else<form method="POST" action="{{ route('resident.alerts.acknowledge', $alert) }}" class="mt-6">@csrf<button type="submit" class="ui-button ui-button-primary">Acknowledge alert</button></form>@endif
    </article>
</x-layouts.app>
