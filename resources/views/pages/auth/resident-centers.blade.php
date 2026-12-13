<x-layouts.app role="resident" :title="__('ui.find_centers')">
    <p class="text-[10px] font-bold uppercase tracking-wide text-primary">Official evacuation centers</p>
    <h1 class="font-heading mt-2 text-3xl font-extrabold">Find a safe center</h1>
    <p class="mt-2 text-sm text-muted">Search verified centers and check available space before traveling.</p>
    <button type="button" id="nearest-btn" class="ui-button ui-button-primary mt-4">Find the nearest center to me</button>
<p id="nearest-msg" role="status" class="mt-2 text-xs text-muted"></p>
<script>
document.getElementById('nearest-btn').addEventListener('click', () => {
    const msg = document.getElementById('nearest-msg');
    if (!navigator.geolocation) { msg.textContent = 'Your browser cannot share location. Search by name instead.'; return; }
    msg.textContent = 'Getting your location…';
    navigator.geolocation.getCurrentPosition(p => {
        const url = new URL(@json(route('resident.centers.index')));
        url.searchParams.set('lat', p.coords.latitude.toFixed(4));
        url.searchParams.set('lng', p.coords.longitude.toFixed(4));
        url.searchParams.set('status', 'open');
        window.location.href = url;
    }, () => { msg.textContent = 'Location is blocked. Allow location access, or search by name.'; },
    { enableHighAccuracy: true, timeout: 10000 });
});
</script>
    <x-ui.center-finder :$centers :$selected :$barangays :$selectedBarangay :$status :$search :$capacity :action="route('resident.centers.index')" />
</x-layouts.app>
