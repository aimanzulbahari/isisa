/**
 * Tab halaman 1-8: tukar tab aktif & gulung ke dalam pandangan
 */
export function initPageTabs() {
    const pageTabs = document.querySelectorAll('#pageTabs .nav-link');
    const tabMenuItems = document.querySelectorAll('#pageTabsMenu .dropdown-item');
    const tabCurrentLabel = document.getElementById('pageTabsCurrent');

    // Selaraskan tab biasa & dropdown (skrin kecil)
    const setActiveTab = (index) => {
        pageTabs.forEach((t, i) => {
            const on = i === index;
            t.classList.toggle('active', on);
            t.setAttribute('aria-selected', String(on));
            t.tabIndex = on ? 0 : -1;

            // Section milik tab ini (jika ada): id sama dengan aria-controls pada tab
            const panel = document.getElementById(t.getAttribute('aria-controls'));
            if (panel) panel.classList.toggle('active', on);
        });
        tabMenuItems.forEach((item, i) => item.classList.toggle('active', i === index));
        if (tabCurrentLabel) tabCurrentLabel.textContent = pageTabs[index].textContent;
    };

    tabMenuItems.forEach((item, i) => item.addEventListener('click', () => setActiveTab(i)));

    // Butang "Seterusnya" (data-tab-next) & "Kembali" (data-tab-prev): buka tab selepas / sebelum tab aktif
    document.querySelectorAll('[data-tab-next], [data-tab-prev]').forEach(button => {
        const step = button.hasAttribute('data-tab-next') ? 1 : -1;
        button.addEventListener('click', () => {
            const tabs = Array.from(pageTabs);
            const target = tabs[tabs.findIndex(t => t.classList.contains('active')) + step];
            if (!target) return;
            target.click();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    // "Set Semula" (data-tab-reset): pulangkan medan dalam tab itu sahaja kepada nilai asal halaman
    document.querySelectorAll('[data-tab-reset]').forEach(button => {
        button.addEventListener('click', () => {
            const panel = button.closest('.tab-pane');
            panel.querySelectorAll('input:not([type="hidden"]):not([readonly]), textarea, select').forEach(field => {
                if (field.type === 'radio' || field.type === 'checkbox') field.checked = field.defaultChecked;
                else if (field.tagName === 'SELECT') {
                    const asal = Array.from(field.options).findIndex(o => o.defaultSelected);
                    field.selectedIndex = Math.max(asal, 0);
                } else field.value = field.type === 'file' ? '' : field.defaultValue;
            });
        });
    });

    pageTabs.forEach((tab, idx) => {
        tab.addEventListener('click', () => {
            setActiveTab(idx);
            tab.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest',
                inline: 'center'
            });
        });
        tab.addEventListener('keydown', e => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            const next = pageTabs[(idx + (e.key === 'ArrowRight' ? 1 : pageTabs.length - 1)) % pageTabs.length];
            next.focus();
            next.click();
        });
    });
}
