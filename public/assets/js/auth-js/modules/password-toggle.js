/**
 * Fungsi Show / Hide Kata Laluan
 * Setiap butang .btn-toggle-password mengawal input dalam .input-icon-wrapper yang sama.
 * Menukar jenis input, ikon dan atribut aksesibiliti (aria-label, aria-pressed).
 */
export function initPasswordToggle() {
    document.querySelectorAll('.btn-toggle-password').forEach(function (toggleBtn) {
        const passwordInput = toggleBtn.closest('.input-icon-wrapper')?.querySelector('input');
        const toggleIcon = toggleBtn.querySelector('i');

        if (!(passwordInput && toggleIcon)) return;

        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isHidden ? 'text' : 'password');

            toggleIcon.classList.toggle('bi-eye', !isHidden);
            toggleIcon.classList.toggle('bi-eye-slash', isHidden);
            toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata laluan' : 'Tunjukkan kata laluan');
            toggleBtn.setAttribute('aria-pressed', String(isHidden));
        });
    });
}
