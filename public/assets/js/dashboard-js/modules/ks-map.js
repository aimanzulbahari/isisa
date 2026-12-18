/**
 * Kitar Semula: peta lokasi kitar semula Shah Alam (Leaflet + OpenStreetMap).
 * <div data-ks-map="[{nama,kategori,alamat,keterangan,lat,lng}]" data-ks-colours="{kategori: warna}"></div>
 * Penapis kategori: butang [data-ks-map-filter="kategori"] dalam elemen yang sama induk (.ks-map-wrap).
 * Halaman Lokasi: klik peta mengisi medan #ksLat dan #ksLng (data-ks-pick).
 */
export function initKsMap() {
    if (typeof L === 'undefined') return;

    document.querySelectorAll('[data-ks-map]').forEach((el) => {
        const points = JSON.parse(el.dataset.ksMap || '[]');
        const colours = JSON.parse(el.dataset.ksColours || '{}');
        const map = L.map(el, { scrollWheelZoom: false, zoomSnap: 0.25 }).setView([3.0738, 101.5183], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const text = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const layers = {};
        const bounds = [];
        points.forEach((p) => {
            const colour = colours[p.kategori] || '#16a34a';
            const marker = L.circleMarker([p.lat, p.lng], { radius: 7, color: '#ffffff', weight: 2, fillColor: colour, fillOpacity: 0.95 });
            marker.bindPopup(
                `<strong>${text(p.nama)}</strong><br><span class="text-muted small">${text(p.kategori)}</span>` +
                (p.alamat ? `<br>${text(p.alamat)}` : '') +
                (p.keterangan ? `<div class="small mt-1" style="white-space:pre-line;max-height:9rem;overflow:auto">${text(p.keterangan)}</div>` : '')
            );
            (layers[p.kategori] ||= L.layerGroup().addTo(map)).addLayer(marker);
            bounds.push([p.lat, p.lng]);
        });
        if (bounds.length) map.fitBounds(bounds, { padding: [20, 20], maxZoom: 14 });

        // Penapis kategori
        const wrap = el.closest('.ks-map-wrap') || document;
        wrap.querySelectorAll('[data-ks-map-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.ksMapFilter;
                const on = btn.getAttribute('aria-pressed') !== 'true';
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
                btn.classList.toggle('opacity-50', !on);
                if (layers[key]) on ? layers[key].addTo(map) : map.removeLayer(layers[key]);
            });
        });

        // Halaman Lokasi: klik untuk pilih koordinat
        if (el.hasAttribute('data-ks-pick')) {
            let pin = null;
            map.on('click', (e) => {
                const lat = document.getElementById('ksLat');
                const lng = document.getElementById('ksLng');
                if (!lat || !lng) return;
                lat.value = e.latlng.lat.toFixed(7);
                lng.value = e.latlng.lng.toFixed(7);
                if (pin) pin.setLatLng(e.latlng); else pin = L.marker(e.latlng).addTo(map);
            });
        }

        // Peta dalam tab/kad yang tersembunyi: kira semula saiz apabila kelihatan
        setTimeout(() => {
            map.invalidateSize();
            if (bounds.length) map.fitBounds(bounds, { padding: [20, 20], maxZoom: 14 });
        }, 200);
    });
}
