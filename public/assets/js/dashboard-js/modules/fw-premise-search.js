/**
 * Kotak carian premis (Sisa Makanan: Rekod Kutipan dan Sunting Kutipan).
 * Guna Select2 yang sudah ada dalam portal. Taip sebahagian nama, seksyen atau ID premis;
 * semua perkataan mesti sepadan, dalam apa-apa susunan ("pasar 6").
 * <select> asal kekal sebagai medan borang. Tanpa Select2, ia berfungsi sebagai dropdown biasa.
 */
export function initPremiseSearch(select) {
    const $ = window.jQuery;
    if (!select || !$ || !$.fn.select2) return;

    // autofocus: selepas "Hantar dan Rekod Lagi", kursor bermula di sini
    const startHere = select.autofocus || document.activeElement === select;
    const $select = $(select);
    const label = document.querySelector(`label[for="${select.id}"]`);
    const norm = s => String(s).toLowerCase().replace(/\s+/g, ' ').trim();

    // Nombor pendek dicari dari digit pertama ("6" = Seksyen 6, bukan 16) dan tidak dalam ID
    const matches = (word, text, id) => (/^\d{1,3}$/.test(word)
        ? new RegExp(`(^|\\D)${word}`).test(text)
        : text.includes(word) || id.includes(word));

    $select.select2({
        width: '100%',
        placeholder: 'Pilih atau cari premis',
        matcher: (params, data) => {
            const words = norm(params.term ?? '').split(' ').filter(Boolean);
            if (!words.length) return data;
            return data.id && words.every(w => matches(w, norm(data.text), norm(data.id))) ? data : null;
        },
        // Nama di atas, seksyen dan ID di bawah
        templateResult: data => {
            if (!data.id) return data.text;
            const parts = data.text.split(' · ');
            const section = parts.pop();
            return $('<span>').append(
                $('<span class="d-block">').text(parts.join(' · ')),
                $('<span class="d-block small text-muted">').text(`${section} · ${data.id}`)
            );
        }
    });

    const $box = $select.next('.select2-container').find('.select2-selection');
    if (label) {
        label.id ||= `${select.id}Label`;
        $box.attr('aria-labelledby', `${label.id} ${$box.attr('aria-labelledby') ?? ''}`.trim());
    }

    // Select2 hanya memberitahu jQuery; modul borang mendengar peristiwa biasa
    $select.on('select2:select', () => select.dispatchEvent(new Event('change', { bubbles: true })));
    $select.on('select2:open', () => {
        const field = document.querySelector('.select2-container--open .select2-search__field');
        if (!field) return;
        field.setAttribute('aria-label', 'Cari premis');
        field.placeholder = 'Taip nama, seksyen atau ID';
        field.focus();
    });
    // Terus taip, atau anak panah ke bawah, membuka senarai (seperti dropdown biasa)
    $box.on('keydown', e => {
        if (e.ctrlKey || e.metaKey || e.altKey || $select.data('select2').isOpen()) return;
        if (e.key === 'ArrowDown') e.preventDefault();
        if (e.key === 'ArrowDown' || (e.key.length === 1 && e.key !== ' ')) $select.select2('open');
    });
    select.form?.addEventListener('reset', () => setTimeout(() => $select.trigger('change.select2')));

    if (startHere) $box.trigger('focus');
}
