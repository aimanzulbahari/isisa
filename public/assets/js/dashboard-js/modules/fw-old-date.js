/**
 * Tarikh yang terlalu lama (modul Sisa Makanan, Record/OldDateField.php): apabila tarikh dalam borang
 * lebih daripada had hari yang lalu, tanda "Ya, ... betul" dipaparkan dan wajib. Tanda itu dibuang
 * apabila tarikh ditukar, kerana ia hanya untuk satu tarikh.
 * Pelayan tetap menyemak semula (Record/OldDate.php).
 */
export function initFwOldDate() {
    const MONTHS = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogos', 'Sep', 'Okt', 'Nov', 'Dis'];   // sama seperti fwDate() dalam Record/Format.php
    const day = iso => { const [y, m, d] = iso.split('-'); return `${d} ${MONTHS[Number(m) - 1]} ${y}`; };

    document.querySelectorAll('[data-fw-old-date]').forEach(box => {
        const input = document.getElementById(box.dataset.fwOldDate);
        if (!input) return;   // Kemasukan Harian: tarikh dipilih sebelum borang
        const ask = box.querySelector('[data-old-date-ask]');
        const tick = box.querySelector('input[name="tarikh_lama"]');

        const update = () => {
            const ago = input.value ? Math.round((Date.parse(box.dataset.today) - Date.parse(input.value)) / 86400000) : 0;
            const show = input.value !== box.dataset.was && ago > Number(box.dataset.days);
            if (tick.value !== input.value) tick.checked = false;
            tick.disabled = !show;
            if (show && tick.value !== input.value) {
                box.querySelector('[data-old-date-text]').textContent = `${ago.toLocaleString('en-MY')} hari yang lalu. Semak tahun dan bulan.`;
                box.querySelector('[data-old-date-label]').textContent = `Ya, ${day(input.value)} betul`;
            }
            tick.value = show ? input.value : '';
            ask.hidden = !show;
        };

        input.addEventListener('input', update);
        input.addEventListener('change', update);
        input.form.addEventListener('reset', () => setTimeout(update));
        update();
    });
}
