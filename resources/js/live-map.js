import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const colors = { selected: '#2563eb', closed: '#64748b', full: '#dc2626', standby: '#d97706', active: '#059669' };

function markerColor(m) {
    if (m.selected) return colors.selected;
    if (m.status === 'closed') return colors.closed;
    if (m.people >= m.capacity) return colors.full;
    if (m.status === 'standby') return colors.standby;
    return colors.active;
}

function popupFor(m) {
    const box = document.createElement('div');
    const title = document.createElement('strong');
    title.textContent = m.name;
    const meta = document.createElement('div');
    meta.textContent = `${m.barangay} · ${m.people} / ${m.capacity} occupied`;
    const link = document.createElement('a');
    link.href = m.url;
    link.textContent = 'View details';
    box.append(title, meta, link);
    return box;
}

const el = document.getElementById('live-map');

if (el) {
    const markers = JSON.parse(el.dataset.markers);
    const map = L.map(el, { scrollWheelZoom: false });

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const points = [];
    markers.forEach((m, i) => {
        const ring = m.selected ? '0 0 0 4px rgba(37,99,235,.3),' : '';
        const icon = L.divIcon({
            className: '',
            html: `<span style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:9999px;border:2px solid #fff;color:#fff;font:700 12px sans-serif;background:${markerColor(m)};box-shadow:${ring}0 2px 6px rgba(0,0,0,.35)">${i + 1}</span>`,
            iconSize: [36, 36],
            iconAnchor: [18, 18],
            popupAnchor: [0, -18],
        });
        L.marker([m.lat, m.lng], { icon, title: m.name }).addTo(map).bindPopup(popupFor(m));
        points.push([m.lat, m.lng]);
    });

    map.fitBounds(points, { padding: [40, 40], maxZoom: 15 });
}