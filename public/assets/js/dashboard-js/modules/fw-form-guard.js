/**
 * Pelindung borang modul Sisa Makanan (semua <form method="post"> dalam <main>):
 *  - butang dikunci selepas borang dihantar, supaya satu rekod tidak disimpan dua kali;
 *  - pelayar bertanya dahulu apabila halaman ditinggalkan sebelum perubahan disimpan. Ini termasuk
 *    "Papar" dalam Kemasukan Harian, dan borang yang baru ditolak oleh pelayan.
 * Borang yang tidak menyimpan rekod: letak data-fw-no-warn untuk melangkau pertanyaan itu.
 * Dipanggil oleh modules/fw-forms.js.
 */
export function initFwFormGuard() {
    const forms = [...document.querySelectorAll('main form[method="post"]')];
    if (!forms.length) return;

    let leaving = false;   // borang sedang dihantar
    let refused = false;   // pelayan menolak simpanan: isi borang belum disimpan
    let watching = false;
    const start = new Map();
    const watched = forms.filter(f => !f.hasAttribute('data-fw-no-warn'));
    const state = form => JSON.stringify([...new FormData(form)].filter(([name]) => name !== 'csrf_token'));

    // ---------- Kunci butang ----------
    const unlock = () => forms.forEach(form => {
        delete form.dataset.fwSent;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('[data-fw-locked]').forEach(b => {
            b.disabled = false;
            b.removeAttribute('data-fw-locked');
            b.querySelector('.spinner-border')?.remove();
            b.querySelector('.bi')?.classList.remove('d-none');
        });
    });

    // Pada document: pemeriksa setiap borang berjalan dahulu dan boleh membatalkan penghantaran
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !forms.includes(form)) return;
        if (form.dataset.fwSent) {
            event.preventDefault();
            return;
        }
        form.dataset.fwSent = '1';
        leaving = true;
        // Selepas pelayar mengambil isi borang, supaya name/value butang turut dihantar
        setTimeout(() => {
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('button[type="submit"]:not(:disabled)').forEach(b => {
                b.disabled = true;
                b.setAttribute('data-fw-locked', '');
            });
            const icon = event.submitter?.querySelector('.bi');
            if (icon) {
                icon.classList.add('d-none');
                icon.insertAdjacentHTML('beforebegin', '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>');
            }
        });
    });

    // Kembali dengan butang Back: halaman yang sama dipaparkan semula, jadi buka kunci
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        leaving = false;
        unlock();
    });

    // ---------- Perubahan belum disimpan ----------
    const ask = event => {
        if (leaving || !(refused || watched.some(f => start.has(f) && state(f) !== start.get(f)))) return;
        event.preventDefault();
        event.returnValue = '';   // pelayar lama
    };
    // Hanya selepas sesuatu ditaip, supaya pelayar masih boleh menyimpan halaman untuk butang Back
    const watch = () => {
        if (watching) return;
        watching = true;
        window.addEventListener('beforeunload', ask);
    };

    setTimeout(() => watched.forEach(f => start.set(f, state(f))));   // selepas modul borang mengisi nilai awal
    watched.forEach(f => ['input', 'change'].forEach(type => f.addEventListener(type, watch)));
    window.addEventListener('load', () => {
        // Pelayan menolak simpanan: pesanan ralat kekal dalam halaman (Record/FlashAlert.php), nilai ditaip dipulangkan
        refused = watched.length > 0 && document.querySelector('#fwFlashAlert.alert-danger, #toast-container .toast-error') !== null;
        if (refused) watch();
    });
}
