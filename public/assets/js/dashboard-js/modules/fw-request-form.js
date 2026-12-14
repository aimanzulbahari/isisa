/**
 * Borang Permohonan Kompos (Sisa Makanan, URS C6):
 *  - medan "Nyatakan Jenis Pemohon" dipaparkan hanya bagi Lain-lain ([data-show-for]); apabila
 *    disembunyikan, ia dinyahdayakan supaya tidak dihantar dan tidak disemak.
 * Pelayan tetap menyemak semula (Request/New/NewController.php).
 */
export function initFwRequestForm() {
    const form = document.getElementById('fwRequestForm');
    if (!form) return;

    const parts = [...form.querySelectorAll('[data-show-for]')];

    function sync() {
        const type = form.querySelector('input[name="jenis_pemohon"]:checked')?.value || '';
        parts.forEach(p => {
            const on = p.dataset.showFor.split(' ').includes(type);
            p.hidden = !on;
            p.querySelectorAll('input, select, textarea').forEach(i => { i.disabled = !on; });
        });
    }

    form.addEventListener('change', e => {
        if (e.target.name === 'jenis_pemohon') sync();
    });
    // "Set Semula" memulangkan pilihan asal selepas pelayar mengemas kini borang
    form.addEventListener('reset', () => setTimeout(sync));
    sync();
}
