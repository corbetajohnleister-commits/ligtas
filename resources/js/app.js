import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';

window.Alpine = Alpine;
Alpine.plugin(focus);
Alpine.start();

const municipalitySelect = document.querySelector('#municipality_id[data-barangays-url]');
const barangaySelect = document.querySelector('#barangay_id');

if (municipalitySelect && barangaySelect) {
    municipalitySelect.addEventListener('change', async () => {
        const municipalityUlid = municipalitySelect.selectedOptions[0]?.dataset.ulid;
        barangaySelect.replaceChildren();
        barangaySelect.disabled = true;

        if (!municipalityUlid) return;

        try {
            const response = await fetch(municipalitySelect.dataset.barangaysUrl.replace('__MUNICIPALITY__', municipalityUlid), {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Barangays unavailable');

            for (const barangay of await response.json()) {
                barangaySelect.add(new Option(barangay.name, barangay.id));
            }
            barangaySelect.disabled = false;
        } catch {
            barangaySelect.add(new Option('Unable to load barangays. Try again.', ''));
        }
    });
}

if (document.getElementById('live-map')) {
    import('./live-map');
}