/**
 * Kitar Semula: tingkah laku borang.
 *  - [data-ks-confirm="teks"] pada butang submit: minta pengesahan (SweetAlert2) sebelum hantar.
 *  - [data-ks-items]: jadual bahan penerimaan (tambah / buang baris, jumlah kg).
 *  - [data-ks-stock]: borang jualan, papar baki bahan di pusat yang dipilih.
 *  - [data-ks-print]: butang cetak.
 *  - [data-ks-autosubmit]: select yang terus menghantar borangnya apabila ditukar.
 */
export function initKsForms() {
    initConfirm();
    initItems();
    initStock();
    document.querySelectorAll('[data-ks-print]').forEach((btn) => btn.addEventListener('click', () => window.print()));
    document.querySelectorAll('[data-ks-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form && el.form.submit()));
}

function initConfirm() {
    document.querySelectorAll('[data-ks-confirm]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            if (btn.dataset.ksConfirmed === '1') return;
            event.preventDefault();
            const form = btn.form;
            const go = () => {
                btn.dataset.ksConfirmed = '1';
                // Hantar dengan nama/nilai butang (cth. aksi=sahkan)
                if (form.requestSubmit) form.requestSubmit(btn); else btn.click();
            };
            if (form && !form.checkValidity()) {
                form.reportValidity();
                return;
            }
            if (typeof Swal === 'undefined') {
                if (window.confirm(btn.dataset.ksConfirm)) go();
                return;
            }
            Swal.fire({
                icon: 'question',
                title: btn.dataset.ksConfirmTitle || 'Teruskan?',
                text: btn.dataset.ksConfirm,
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((r) => { if (r.isConfirmed) go(); });
        });
    });
}

function initItems() {
    document.querySelectorAll('[data-ks-items]').forEach((table) => {
        const body = table.querySelector('tbody');
        const total = table.querySelector('[data-ks-items-total]');
        const template = table.querySelector('template');
        const sum = () => {
            let kg = 0;
            body.querySelectorAll('input[data-ks-kg]').forEach((i) => { kg += parseFloat(String(i.value).replace(/,/g, '')) || 0; });
            if (total) total.textContent = kg.toLocaleString('en-MY', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        };
        const remove = (row) => {
            if (body.querySelectorAll('tr').length > 1) row.remove(); else row.querySelectorAll('input, select').forEach((i) => { i.value = ''; });
            sum();
        };
        body.addEventListener('input', sum);
        body.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-ks-remove]');
            if (btn) remove(btn.closest('tr'));
        });
        table.querySelector('[data-ks-add]')?.addEventListener('click', () => {
            if (!template) return;
            body.appendChild(template.content.cloneNode(true));
            body.lastElementChild?.querySelector('select')?.focus();
        });
        sum();
    });
}

function initStock() {
    const form = document.querySelector('[data-ks-stock]');
    if (!form) return;
    const stock = JSON.parse(form.dataset.ksStock || '{}');
    const pusat = form.querySelector('[name="pusat_id"]');
    const bahan = form.querySelector('[name="bahan_id"]');
    const out = form.querySelector('[data-ks-stock-out]');
    if (!pusat || !bahan || !out) return;
    const show = () => {
        const kg = (stock[pusat.value] || {})[bahan.value];
        if (!pusat.value || !bahan.value) { out.textContent = ''; return; }
        const value = Number(kg || 0);
        out.textContent = `Baki di pusat ini (belum dijual): ${value.toLocaleString('en-MY', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} kg`;
        out.classList.toggle('text-danger', value <= 0);
    };
    pusat.addEventListener('change', show);
    bahan.addEventListener('change', show);
    show();
}
