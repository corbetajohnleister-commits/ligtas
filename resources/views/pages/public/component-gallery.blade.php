<x-layouts.app :role="$role" :title="__('ui.component_gallery')">
    <div class="mb-7"><p class="text-xs font-bold uppercase tracking-widest text-primary">{{ __('ui.system') }}</p><h1 class="font-heading mt-2 text-3xl font-extrabold">{{ __('ui.component_gallery') }}</h1></div>
    <div class="grid gap-5 xl:grid-cols-3">
        <x-ui.stat-card :label="__('ui.evacuees')" value="1,356" :detail="__('ui.municipality')" />
        <x-ui.stat-card :label="__('ui.evacuation_centers')" value="5" :detail="__('ui.active')" />
        <x-ui.stat-card :label="__('ui.occupancy')" value="63%" :detail="__('ui.near_capacity')" />
    </div>
    <div class="mt-5 grid gap-5 xl:grid-cols-2">
        <x-ui.card class="p-6"><h2 class="font-heading mb-5 text-lg font-bold">{{ __('ui.statuses') }}</h2><div class="flex flex-wrap gap-2"><x-ui.pill tone="success">{{ __('ui.active') }}</x-ui.pill><x-ui.pill tone="warning">{{ __('ui.near_capacity') }}</x-ui.pill><x-ui.pill tone="danger">{{ __('ui.critical') }}</x-ui.pill><x-ui.pill tone="info">{{ __('ui.in_progress') }}</x-ui.pill></div><p class="mb-2 mt-6 text-xs text-muted">{{ __('ui.occupancy') }}</p><x-ui.bar percent="64" /><p class="mb-2 mt-4 text-xs text-muted">{{ __('ui.near_capacity') }}</p><x-ui.bar percent="84" /></x-ui.card>
        <x-ui.card class="p-6"><h2 class="font-heading mb-5 text-lg font-bold">{{ __('ui.fields') }}</h2><x-ui.field :label="__('ui.search')" name="search" disabled /><div class="mt-4"><x-ui.select :label="__('ui.status')" name="status" disabled><option>{{ __('ui.active') }}</option></x-ui.select></div></x-ui.card>
    </div>
    <x-ui.card class="mt-5 p-6"><h2 class="font-heading mb-5 text-lg font-bold">{{ __('ui.buttons') }}</h2><div class="flex flex-wrap gap-3"><x-ui.button disabled>{{ __('ui.primary_action') }}</x-ui.button><x-ui.button variant="secondary" disabled>{{ __('ui.secondary_action') }}</x-ui.button><x-ui.button variant="danger" disabled>{{ __('ui.danger_action') }}</x-ui.button></div></x-ui.card>
    <div class="mt-5 grid gap-5 xl:grid-cols-2"><x-ui.card class="p-6"><h2 class="font-heading mb-5 text-lg font-bold">{{ __('ui.evacuation_centers') }}</h2><x-ui.table><thead><tr><th>{{ __('ui.name') }}</th><th>{{ __('ui.status') }}</th></tr></thead><tbody><tr><td>{{ __('ui.example_center') }}</td><td><x-ui.pill tone="success">{{ __('ui.active') }}</x-ui.pill></td></tr></tbody></x-ui.table></x-ui.card><x-ui.card class="p-6"><h2 class="font-heading mb-5 text-lg font-bold">{{ __('ui.reports') }}</h2><x-ui.trend-chart :values="[420, 510, 590, 680, 752, 800]" /></x-ui.card></div>
</x-layouts.app>
