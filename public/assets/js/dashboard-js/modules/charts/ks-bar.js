import { chartTooltip, axisTicks, gridStyle, bottomLegend } from './chart-defaults.js';

/**
 * Kitar Semula: carta bar (Graf Bulanan dan pecahan kategori).
 * Data daripada atribut data-ks-chart (lihat KsReport::monthlyChart):
 *   { labels, series: [{ name, colour, data }], unit, stacked? }
 * Angka penuh sentiasa ada dalam jadual berhampiran carta.
 */
export function initKsBar() {
    if (typeof Chart === 'undefined') return;

    document.querySelectorAll('canvas[data-ks-chart]').forEach((canvas) => {
        const data = JSON.parse(canvas.dataset.ksChart);
        const unit = data.unit || '';
        const fmt = (value) => Number(value || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: data.series.map((s) => ({
                    label: s.name,
                    data: s.data,
                    backgroundColor: s.colour,
                    borderRadius: data.stacked ? 0 : 4,
                    maxBarThickness: 28
                }))
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: bottomLegend,
                    tooltip: {
                        ...chartTooltip,
                        callbacks: {
                            label: (item) => ` ${item.dataset.label}: ${fmt(item.parsed.y)} ${unit}`
                        }
                    }
                },
                scales: {
                    x: { stacked: !!data.stacked, grid: { display: false }, ticks: { ...axisTicks, maxRotation: 0, autoSkipPadding: 8 } },
                    y: { stacked: !!data.stacked, beginAtZero: true, border: { display: false }, grid: gridStyle, ticks: { ...axisTicks, padding: 8, maxTicksLimit: 6 } }
                }
            }
        });
    });
}
