/**
 * Pilihan "Lain-lain": paparkan medan teks apabila radio itu dipilih.
 * Penggunaan: <input type="radio" data-other-target="idBekas"> dan <div id="idBekas" class="d-none"><input disabled></div>
 */
export function initOtherOption() {
    document.querySelectorAll('[data-other-target]').forEach(radio => {
        const wrap = document.getElementById(radio.dataset.otherTarget);
        const form = radio.closest('form');
        if (!wrap || !form) return;
        const input = wrap.querySelector('input');

        const update = () => {
            wrap.classList.toggle('d-none', !radio.checked);
            input.disabled = !radio.checked;
            if (!radio.checked) input.value = '';
        };

        form.addEventListener('change', update);
        // "Set Semula": tunggu borang dikosongkan dahulu
        form.addEventListener('reset', () => setTimeout(update));
        update();
    });
}
