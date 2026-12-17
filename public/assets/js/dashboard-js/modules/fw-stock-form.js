/**
 * Borang Rekod Jualan / Agihan (Sisa Makanan, URS C5):
 *  - jenis pergerakan memaparkan medan yang berkaitan sahaja ([data-show-for]); medan lain
 *    disembunyikan dan dinyahdayakan supaya tidak dihantar dan tidak disemak;
 *  - label dan teks bantuan Nota mengikut jenis (Sebab Pelarasan bagi pelarasan stok);
 *  - berat tidak melebihi baki stok pusat, sekarang dan pada tarikh yang diisi (kecuali
 *    pelarasan yang menambah stok);
 *  - amaran (boleh disimpan): stok yang sudah dijanjikan kepada permohonan, no. resit berulang;
 *  - panel "Baki Stok Pusat": masuk, keluar, pelarasan, baki sekarang dan selepas rekod ini.
 * Data rujukan dalam <script type="application/json" id="fwStockData">.
 * Pelayan tetap menyemak semula (Stock/New/NewController.php).
 */
export function initFwStockForm() {
    const form = document.getElementById('fwStockForm');
    const dataEl = document.getElementById('fwStockData');
    if (!form || !dataEl) return;

    const ref = JSON.parse(dataEl.textContent);
    const E = form.elements;
    const parts = [...form.querySelectorAll('[data-show-for]')];   // susunan dokumen: bekas luar dahulu
    const noteLabel = document.getElementById('stockNoteLabel');
    const noteHelp = document.getElementById('stockNoteHelp');
    const noteFeedback = document.getElementById('stockNoteFeedback');
    const weightHelp = document.getElementById('stockWeightHelp');
    const weightFeedback = document.getElementById('stockWeightFeedback');
    const panel = document.getElementById('stockBalance');
    const receiptSame = document.getElementById('stockReceiptSame');
    const weightMsg = weightFeedback.textContent;

    const fmt = n => Number(n).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const signed = n => (n === 0 ? '' : n > 0 ? '+' : '−') + fmt(Math.abs(n));
    const chosen = name => form.querySelector(`input[name="${name}"]:checked`)?.value || '';
    const alertBox = (kind, html) => `<div class="alert alert-${kind} small py-2 px-3 mt-3 mb-0">${html}</div>`;

    // Medan bagi jenis dipilih sahaja
    function syncParts() {
        const type = chosen('jenis');
        parts.forEach(p => {
            const on = p.dataset.showFor.split(' ').includes(type);
            p.hidden = !on;
            p.querySelectorAll('input, select, textarea').forEach(i => { i.disabled = !on; });
        });
        const note = ref.notes[type] || ref.notes.FREE_DISTRIBUTION;
        noteLabel.textContent = note.label;
        noteHelp.textContent = note.help;
        noteFeedback.textContent = note.error;
        E.nota.required = note.required;
    }

    // Paling banyak boleh keluar pada tarikh itu: baki terendah dari hari itu hingga sekarang
    // (sama seperti FwStockSampleData::lowest())
    function mostOn(days, date) {
        let start = 0;
        const later = [];
        days.forEach(([day, balance]) => { if (day <= date) start = balance; else later.push(balance); });
        return Math.max(0, Math.min(start, ...later));
    }

    // No. resit yang sama dalam jualan lain: amaran sahaja
    function checkReceipt() {
        const key = E.no_resit.value.replace(/\s+/g, '').toLowerCase();
        const same = (chosen('jenis') === 'SALE' && key !== '' && Object.hasOwn(ref.receipts, key)) ? ref.receipts[key] : [];
        const text = same.length ? `No. resit ini sudah digunakan dalam ${same.join(', ')}. Semak jika jualan ini direkod dua kali.` : '';
        if (receiptSame.textContent !== text) receiptSame.textContent = text;
        E.no_resit.classList.toggle('is-warning', same.length > 0);
    }

    function update() {
        checkReceipt();
        const stock = ref.stock[E.pusat_kompos.value];
        const adding = chosen('jenis') === 'ADJUSTMENT' && chosen('arah') === 'IN';
        const kg = E.berat.value === '' ? null : parseFloat(E.berat.value);
        const typed = kg !== null && !Number.isNaN(kg);

        // Berat tidak melebihi baki stok pusat (dibandingkan dalam sen untuk elak ralat perpuluhan)
        const over = !!stock && typed && !adding && Math.round(kg * 100) > Math.round(stock.balance * 100);
        const most = stock && E.tarikh.value ? mostOn(ref.days[E.pusat_kompos.value] || [], E.tarikh.value) : Infinity;
        const overDate = !!stock && typed && !adding && !over && Math.round(kg * 100) > Math.round(most * 100);
        E.berat.setCustomValidity(over || overDate ? 'lebih' : '');
        weightFeedback.textContent = over ? `Melebihi baki stok pusat (${fmt(Math.max(0, stock.balance))} kg).`
            : overDate ? `Pada tarikh itu, paling banyak ${fmt(most)} kg boleh dikeluarkan.` : weightMsg;

        // Stok yang tinggal kurang daripada yang sudah dijanjikan kepada permohonan: amaran sahaja
        const promised = stock ? (ref.promised[E.pusat_kompos.value] || 0) : 0;
        const short = !!stock && typed && !adding && !over && !overDate && Math.round((stock.balance - kg) * 100) < Math.round(promised * 100);
        E.berat.classList.toggle('is-warning', short);
        weightHelp.textContent = adding ? 'Ditambah ke baki stok pusat.' : 'Tidak boleh melebihi baki stok pusat.';

        // Panel Baki Stok Pusat
        if (!stock) {
            panel.innerHTML = '<p class="small text-muted mb-0">Pilih pusat kompos untuk melihat baki stok.</p>';
            return;
        }
        const row = (label, value) => `<dt class="col-7 fw-normal text-muted">${label}</dt><dd class="col-5 mb-1 text-end">${value}</dd>`;
        let html = `<div class="stat-value tabular-nums mb-2">${fmt(stock.balance)} kg</div>` +
            '<dl class="row small tabular-nums mb-0">' +
            row('Kompos masuk', `${fmt(stock.in)} kg`) +
            row('Keluar', `${fmt(stock.out)} kg`) +
            row('Pelarasan', stock.adjusted === 0 ? '-' : `${signed(stock.adjusted)} kg`) +
            (promised > 0 ? row('Dijanjikan kepada permohonan', `${fmt(promised)} kg`) : '');
        if (typed) {
            const after = stock.balance + (adding ? kg : -kg);
            html += row('<strong>Baki selepas ini</strong>', `<strong>${fmt(after)} kg</strong>`);
        }
        html += '</dl>';
        if (over) {
            html += alertBox('danger', '<strong>Melebihi baki stok.</strong> Kurangkan berat atau semak pusat yang dipilih.');
        } else if (overDate) {
            html += alertBox('danger', `<strong>Stok tidak cukup pada tarikh itu.</strong> Paling banyak ${fmt(most)} kg boleh dikeluarkan. Semak tarikh atau berat.`);
        } else if (short) {
            html += alertBox('warning', '<strong>Sebahagian stok ini sudah dijanjikan.</strong> Baki selepas ini tidak cukup untuk permohonan kompos yang belum diserahkan.');
        } else if (stock.balance <= 0 && !adding) {
            html += alertBox('warning', 'Tiada stok kompos di pusat ini.');
        }
        panel.innerHTML = html;
    }

    form.querySelectorAll('input[name="jenis"]').forEach(r => r.addEventListener('change', syncParts));
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', () => setTimeout(update));
    form.addEventListener('reset', () => setTimeout(() => { syncParts(); update(); }));

    syncParts();
    update();
}
