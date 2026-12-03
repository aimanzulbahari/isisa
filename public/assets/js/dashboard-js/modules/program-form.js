/**
 * Daftar Program (#programForm): "Set Semula" setiap section, semakan sebelum "Hantar".
 * Pelayan tetap mengesahkan semula semua medan (NewController.php).
 */
export function initProgramForm() {
    const form = document.getElementById('programForm');
    if (!form) return;

    // "Set Semula": kosongkan medan dalam section itu sahaja
    form.querySelectorAll('[data-section-reset]').forEach(button => {
        button.addEventListener('click', () => {
            const section = button.closest('.tab-pane');
            section.querySelectorAll('input:not([type="hidden"]):not([readonly]), textarea, select').forEach(field => {
                if (field.type === 'radio' || field.type === 'checkbox') field.checked = false;
                else field.value = '';
            });
            form.dispatchEvent(new Event('change'));          // sembunyikan semula medan "Lain-Lain"
            section.dispatchEvent(new Event('section-reset')); // kosongkan jadual (popup-table.js)
        });
    });

    // No. Rujukan (pratonton) berubah ikut Kategori Program; juga selepas "Set Semula"
    const category = form.querySelector('#programCategory');
    const refNo = form.querySelector('#programRefNo');
    form.addEventListener('change', () => {
        refNo.value = category.selectedOptions[0]?.dataset.refNo || refNo.dataset.empty;
    });

    // Enter dalam medan satu baris tidak patut menghantar borang
    form.addEventListener('keydown', e => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault();
    });

    form.addEventListener('submit', e => {
        const invalid = form.querySelector(':invalid:not(fieldset)');
        if (!invalid) {
            form.querySelector('#btnSubmitProgram').disabled = true; // elak dihantar dua kali
            return;
        }
        e.preventDefault();
        form.classList.add('was-validated');

        // Buka tab yang mempunyai medan bermasalah
        const section = invalid.closest('.tab-pane');
        document.getElementById(section.getAttribute('aria-labelledby')).click();
        const label = invalid.type === 'radio'
            ? invalid.closest('fieldset')?.querySelector('legend')
            : section.querySelector(`label[for="${invalid.id}"]`);
        if (typeof toastr !== 'undefined') {
            toastr.error('Sila lengkapkan medan: ' + (label ? label.textContent.trim() : 'yang diperlukan'));
        }
        invalid.focus();
    });
}
