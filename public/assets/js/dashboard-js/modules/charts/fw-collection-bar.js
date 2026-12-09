import { chartTooltip, axisTicks, gridStyle, showEmptyChart } from './chart-defaults.js';

/**
 * Laporan Aliran (Sisa Makanan): kutipan mengikut hari atau bulan.
 * Data daripada atribut data-chart pada kanvas (see Report/Flow/FlowController.php):
 *   [{ label: "2/11", name: "2 November 2026", kg: 812.5 }, ...]
 */
export function initFwCollectionBar() {
    const canvas = document.getElementById('fwCollectionChart');
    if (!canvas || typeof Chart === 'undefined' || showEmptyChart(canvas)) return;

    const rows = JSON.parse(canvas.dataset.chart || '[]');
    const colour = getComputedStyle(document.documentElement).getPropertyValue('--isisa-primary').trim() || '#386641';
    const kg = value => value.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: rows.map(row => row.label),
            datasets: [{
                label: 'Dikutip (kg)',
                data: rows.map(row => row.kg),
                backgroundColor: colour,
                borderRadius: { topLeft: 4, topRight: 4 },
                maxBarThickness: 24,
                categoryPercentage: 0.8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            // Tunjuk nilai apabila tetikus berada di mana-mana pada lajur hari itu
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...chartTooltip,
                    displayColors: false,
                    callbacks: {
                        title: items => rows[items[0].dataIndex].name,
                        label: item => `${kg(item.parsed.y)} kg`
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { ...axisTicks, maxRotation: 0, autoSkipPadding: 12 } },
                y: { beginAtZero: true, border: { display: false }, grid: gridStyle, ticks: { ...axisTicks, padding: 8, maxTicksLimit: 6 } }
            }
        }
    });
}
