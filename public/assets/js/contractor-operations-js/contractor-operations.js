/* ==========================================================================
   Operasi-Kontraktor: skrip antara muka modul
   (MyModules/Waste-Management/Contractor-Operations)
   ========================================================================== */
(function () {
    'use strict';
    const $ = (s, el = document) => el.querySelector(s);
    const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
    const fmt = n => Math.round(n).toLocaleString('en-MY');
    const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);

    // Pengesahan sebelum tindakan penting (SweetAlert2 jika ada)
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-opk-confirm]');
        if (!b || b.dataset.opkConfirmed === '1') return;
        e.preventDefault();
        const go = () => {
            b.dataset.opkConfirmed = '1';
            if (b.form) {
                // Kekalkan nama/nilai butang yang ditekan
                const h = document.createElement('input');
                h.type = 'hidden'; h.name = b.name; h.value = b.value;
                b.form.appendChild(h);
                b.form.submit();
            } else if (b.href) {
                window.location.href = b.href;
            }
        };
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'question', title: 'Teruskan?', text: b.dataset.opkConfirm, showCancelButton: true,
                confirmButtonText: 'Ya', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => { if (r.isConfirmed) go(); });
        } else if (window.confirm(b.dataset.opkConfirm)) {
            go();
        }
    });

    // Hantar borang apabila pilihan berubah (pilih bulan / tahun)
    $$('[data-opk-autosubmit]').forEach(el => el.addEventListener('change', () => {
        // Hanya hantar medan yang diubah jika ada medan bulan berganda
        if (el.name === 'bulan') $$('[name=bulan]', el.form).forEach(o => { if (o !== el) o.disabled = true; });
        el.form.submit();
    }));
    $$('[data-opk-print]').forEach(b => b.addEventListener('click', () => window.print()));

    // Pilihan tempoh pantas (KPI)
    const penapis = $('#opkKpiFilter');
    if (penapis) {
        $$('[data-range]', penapis).forEach(b => b.addEventListener('click', () => {
            const now = new Date(), y = now.getFullYear(), m = now.getMonth();
            let dari, hingga = now;
            switch (b.dataset.range) {
                case 'bulan': dari = new Date(y, m, 1); break;
                case 'bulanlepas': dari = new Date(y, m - 1, 1); hingga = new Date(y, m, 0); break;
                case 'suku': dari = new Date(y, Math.floor(m / 3) * 3, 1); break;
                default: dari = new Date(y, 0, 1);
            }
            penapis.elements.dari.value = iso(dari);
            penapis.elements.hingga.value = iso(hingga);
            penapis.submit();
        }));
    }

    // ---------------- Borang laporan operasi ----------------
    const borang = $('#opkReportForm');
    if (!borang) return;
    const KEN = JSON.parse(borang.dataset.ken || '{}');
    const LAL = JSON.parse(borang.dataset.lal || '{}');
    const TEMPOH = JSON.parse(borang.dataset.tempoh || '{}');
    const TOL = parseFloat(borang.dataset.toleransi || '0.05');
    const senarai = $('#senaraiTrip');
    const selKtr = $('#selKtr'), tMula = $('#tMula'), tTamat = $('#tTamat');
    const jenis = () => (borang.querySelector('input[name=jenis_laporan]:checked') || {}).value || 'Harian';

    // Tapis kenderaan & laluan mengikut kontraktor dipilih
    const tapis = card => {
        const k = parseInt(selKtr.value || 0, 10);
        $$('.selKen option', card).forEach(o => { if (o.value) o.hidden = !!(k && KEN[o.value] && KEN[o.value].k !== k); });
        $$('.selLal option', card).forEach(o => { if (o.value) o.hidden = !!(k && LAL[o.value] && LAL[o.value].k !== k); });
        ['.selKen', '.selLal'].forEach(s => { const el = $(s, card); if (el.selectedOptions[0] && el.selectedOptions[0].hidden) el.value = ''; });
    };

    // Kira jumlah & semakan segera setiap trip
    const kira = () => {
        let kut = 0, ter = 0, kutT = 0;
        $$('.opk-trip-card', senarai).forEach((c, i) => {
            $('.trip-no', c).textContent = i + 1;
            const k = parseFloat($('.wKutip', c).value) || 0, t = $('.wTerima', c).value;
            const ken = KEN[$('.selKen', c).value];
            kut += k;
            const msg = [];
            if (t !== '') {
                const tv = parseFloat(t) || 0; ter += tv; kutT += k;
                if (tv > 0) {
                    const b = (k - tv) / tv;
                    msg.push('beza ' + (b >= 0 ? '+' : '') + (b * 100).toFixed(1) + '%' + (Math.abs(b) > TOL ? ' (luar toleransi)' : ''));
                }
            }
            if (ken && k > ken.kap) msg.push('melebihi kapasiti ' + fmt(ken.kap) + ' kg');
            const s = $('.trip-sum', c);
            s.textContent = msg.join(' · ');
            s.classList.toggle('text-danger', /luar|melebihi/.test(s.textContent));
            $('.wKutip', c).classList.toggle('is-invalid', $('.wKutip', c).value !== '' && k <= 0);
        });
        $('#jumKutip').textContent = fmt(kut);
        $('#jumTerima').textContent = fmt(ter);
        $('#jumBeza').textContent = ter > 0 ? ((kutT - ter) / ter * 100 >= 0 ? '+' : '') + ((kutT - ter) / ter * 100).toFixed(2) + '%' : '-';
    };

    // Tempoh automatik mengikut jenis laporan + papar tarikh akhir hantar
    const aturTempoh = ubahMula => {
        const j = jenis();
        if (!tMula.value) return;
        const m = new Date(tMula.value + 'T00:00:00');
        if (ubahMula) {
            if (j === 'Harian') tTamat.value = tMula.value;
            if (j === 'Mingguan') { const t = new Date(m); t.setDate(t.getDate() + 6); tTamat.value = iso(t); }
            if (j === 'Bulanan') { m.setDate(1); tMula.value = iso(m); tTamat.value = iso(new Date(m.getFullYear(), m.getMonth() + 1, 0)); }
        }
        if (tTamat.value) {
            const a = new Date(tTamat.value + 'T00:00:00'); a.setDate(a.getDate() + (TEMPOH[j] || 1));
            $('#hintAkhir').textContent = 'Tarikh akhir penghantaran: ' + a.toLocaleDateString('ms-MY');
        }
    };
    $$('input[name=jenis_laporan]', borang).forEach(r => r.addEventListener('change', () => aturTempoh(true)));
    tMula.addEventListener('change', () => aturTempoh(true));
    tTamat.addEventListener('change', () => aturTempoh(false));
    aturTempoh(false);

    selKtr.addEventListener('change', () => $$('.opk-trip-card', senarai).forEach(tapis));
    senarai.addEventListener('input', kira);
    senarai.addEventListener('change', e => {
        // Pilih laluan -> isi automatik lokasi & jenis sisa
        if (e.target.classList.contains('selLal')) {
            const l = LAL[e.target.value], c = e.target.closest('.opk-trip-card');
            if (l) { if (l.s) $('.selSek', c).value = l.s; $('.selJenis', c).value = l.j; }
        }
        kira();
    });
    $('#tambahTrip').addEventListener('click', () => {
        const cards = $$('.opk-trip-card', senarai), last = cards[cards.length - 1];
        const baru = last.cloneNode(true);
        $$('.invalid-feedback', baru).forEach(e => e.remove());
        $$('input', baru).forEach(i => { if (i.name !== 't_tarikh[]') i.value = ''; i.classList.remove('is-invalid'); });
        // Kekalkan tarikh, kenderaan, laluan, lokasi, jenis & fasiliti supaya cepat mengisi trip seterusnya
        $$('select', last).forEach((s, i) => { $$('select', baru)[i].value = s.value; });
        senarai.appendChild(baru);
        tapis(baru); kira();
        $('.wKutip', baru).focus();
    });
    senarai.addEventListener('click', e => {
        const b = e.target.closest('.buang-trip');
        if (!b) return;
        const c = b.closest('.opk-trip-card');
        if ($$('.opk-trip-card', senarai).length > 1) c.remove(); else $$('input', c).forEach(i => { i.value = ''; });
        kira();
    });
    // Lalai tarikh trip pertama = tempoh mula
    $$('.opk-trip-card', senarai).forEach(c => { const t = $('input[name="t_tarikh[]"]', c); if (!t.value && tMula.value) t.value = tMula.value; tapis(c); });
    kira();

    // Senarai fail dipilih
    $$('.opk-upload-box input[type=file]', borang).forEach(inp => inp.addEventListener('change', () => {
        const n = Array.from(inp.files).map(f => f.name + ' (' + Math.round(f.size / 1024) + ' KB)');
        inp.closest('.opk-upload-box').querySelector('.file-list').textContent = n.length ? n.join(', ') : 'Tiada fail dipilih';
    }));
})();
