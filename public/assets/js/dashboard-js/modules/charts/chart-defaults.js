/**
 * Tetapan lalai bersama untuk semua carta Chart.js (tema korporat hijau MBSA)
 */
export const chartFont = {
    family: "'Inter', sans-serif",
    size: 12
};
export const chartTooltip = {
    backgroundColor: '#1b261d',
    padding: 10,
    cornerRadius: 10
};

export const axisTicks = {
    color: '#5c6b5e',
    font: chartFont
};
export const gridStyle = {
    color: '#edf1ec',
    drawTicks: false
};
export const bottomLegend = {
    position: 'bottom',
    labels: {
        usePointStyle: true,
        pointStyle: 'circle',
        padding: 16,
        color: '#5c6b5e',
        font: {
            ...chartFont,
            weight: '500'
        }
    }
};

/**
 * Data sebenar daripada atribut data-chart (JSON dari PHP). null = tiada atribut,
 * carta menggunakan data contoh (halaman Components).
 */
export function chartData(canvas) {
    return canvas.dataset.chart ? JSON.parse(canvas.dataset.chart) : null;
}

/**
 * Kanvas dengan atribut "data-empty" (tiada data): sembunyikan carta dan paparkan "Tiada data".
 */
export function showEmptyChart(canvas) {
    if (!canvas.hasAttribute('data-empty')) return false;
    const note = document.createElement('div');
    note.className = 'position-absolute top-50 start-50 translate-middle text-muted small';
    note.textContent = 'Tiada data';
    canvas.classList.add('d-none');
    canvas.after(note);
    return true;
}
