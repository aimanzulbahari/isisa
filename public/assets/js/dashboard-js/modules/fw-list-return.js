/**
 * Senarai modul Sisa Makanan: butang kembali (anak panah kiri) membuka semula senarai dengan
 * carian, tapisan dan halaman yang terakhir dilihat dalam tab ini. Pautan menu dan laluan
 * (breadcrumb) tetap membuka senarai penuh. Dipanggil oleh modules/fw-forms.js.
 */
export function initFwListReturn() {
    const key = path => `fw-list:${path}`;
    try {
        if (document.querySelector('main form[method="get"][role="search"]')) {
            sessionStorage.setItem(key(location.pathname), location.search);
        }
        document.querySelectorAll('main a[href]:has(.bi-arrow-left)').forEach(link => {
            const url = new URL(link.href);
            const last = sessionStorage.getItem(key(url.pathname));
            if (last && !url.search && url.pathname !== location.pathname) link.href = url.pathname + last;
        });
    } catch {
        // Storan pelayar disekat: butang membuka senarai penuh seperti biasa
    }
}
