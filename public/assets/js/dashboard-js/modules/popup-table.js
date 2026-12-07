/**
 * Jadual dengan popup: tambah & padam baris (cth: Daftar Program - Agensi, Objektif).
 *
 * Penggunaan:
 *   <form data-popup-table="idJadual" data-row-name="agensi"> ... medan popup (dalam .modal) ... </form>
 *   <table id="idJadual"> ... <tr data-empty-row> ... </table>   (jadual berada dalam .tab-pane dan <form> halaman)
 *   Pilihan: data-max-rows="3" (had baris), data-rows='[{...}]' (baris sedia ada)
 *
 * Lajur jadual: Bil, kemudian medan popup mengikut susunan, kemudian Tindakan.
 * Setiap baris menyimpan input tersembunyi, cth: agensi[0][nama_agensi], supaya boleh dihantar ke pelayan.
 */
export function initPopupTables() {
    document.querySelectorAll('form[data-popup-table]').forEach(setupPopupTable);
}

function setupPopupTable(popupForm) {
    const table = document.getElementById(popupForm.dataset.popupTable);
    const modalEl = popupForm.closest('.modal');
    if (!table || !modalEl) return;

    const tbody = table.querySelector('tbody');
    const emptyRow = tbody.querySelector('[data-empty-row]');
    const fields = Array.from(popupForm.querySelectorAll('input[name], textarea[name], select[name]'));
    let nextIndex = 0; // nombor unik untuk nama input

    // Butang "Tambah Data" yang membuka popup ini
    const openButtons = document.querySelectorAll(`[data-bs-target="#${modalEl.id}"]`);
    const maxRows = Number(popupForm.dataset.maxRows) || Infinity;

    // Nombor Bil, baris "Tiada data" & had bilangan baris (data-max-rows)
    const refresh = () => {
        const rows = tbody.querySelectorAll('tr[data-row]');
        rows.forEach((row, i) => row.cells[0].textContent = i + 1);
        emptyRow.classList.toggle('d-none', rows.length > 0);
        openButtons.forEach(button => button.disabled = rows.length >= maxRows);
    };

    // textContent digunakan supaya teks pengguna tidak dibaca sebagai HTML
    const addRow = values => {
        const row = tbody.insertRow();
        row.dataset.row = '';
        row.insertCell().className = 'text-muted';

        fields.forEach(field => {
            const cell = row.insertCell();
            const text = document.createElement('div');
            const value = values[field.name] ?? '';
            text.textContent = value || '-';
            text.style.whiteSpace = 'pre-line';

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `${popupForm.dataset.rowName}[${nextIndex}][${field.name}]`;
            input.value = value;

            cell.append(text, input);
        });
        nextIndex += 1;

        const actionCell = row.insertCell();
        actionCell.className = 'text-center';
        actionCell.innerHTML = '<button type="button" class="btn-action" aria-label="Padam rekod" title="Padam"><i class="bi bi-trash" aria-hidden="true"></i></button>';
        actionCell.firstElementChild.addEventListener('click', () => {
            row.remove();
            refresh();
        });
        refresh();
    };

    popupForm.addEventListener('submit', e => {
        e.preventDefault();
        fields.forEach(field => field.value = field.value.trim()); // ruang kosong sahaja tidak diterima

        if (!popupForm.checkValidity()) {
            popupForm.classList.add('was-validated');
            return;
        }
        addRow(Object.fromEntries(fields.map(field => [field.name, field.value])));
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    });

    // Popup sentiasa kosong apabila ditutup
    modalEl.addEventListener('hidden.bs.modal', () => {
        popupForm.reset();
        popupForm.classList.remove('was-validated');
    });

    // "Set Semula" pada section (program-form.js): buang semua baris
    table.closest('.tab-pane')?.addEventListener('section-reset', () => {
        tbody.querySelectorAll('tr[data-row]').forEach(row => row.remove());
        refresh();
    });

    // Baris yang disimpan semula selepas pelayan menolak borang
    JSON.parse(popupForm.dataset.rows || '[]').forEach(addRow);
}
