<x-layouts.app role="resident" :title="__('ui.find_centers')">
    <p class="text-[10px] font-bold uppercase tracking-wide text-primary">Official evacuation centers</p>
    <h1 class="font-heading mt-2 text-3xl font-extrabold">Find a safe center</h1>
    <p class="mt-2 text-sm text-muted">Search verified centers and check available space before traveling.</p>
    <x-ui.center-finder :$centers :$selected :$barangays :$selectedBarangay :$status :$search :$capacity :action="route('resident.centers.index')" />
</x-layouts.app>
