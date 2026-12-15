import { chartTooltip, axisTicks, gridStyle, bottomLegend } from './chart-defaults.js';

/**
 * Sisa Binaan: berat diterima sebulan (tan), bar bertindan mengikut jenis atau sumber sisa.
 * Data daripada atribut data-cw-chart (see CwAnalysis.php, cwChartData):
 *   { labels, names, urls, locked, series: [{ name, colour, data }] }
 * Bulan yang belum dikunci: warna pudar dan "*" pada nama bulan. Klik bar membuka rekod bulan itu
 * (pautan yang sama ada dalam jadual, untuk papan kekunci).
 */
export function initCwStackedBar() {
    if (typeof Chart === 'undefined') return;

    document.querySelectorAll('canvas[data-cw-chart]').forEach((canvas) => {
        const data = JSON.parse(canvas.dataset.cwChart);
        const tan = (value) => value.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const total = (i) => data.series.reduce((sum, s) => sum + (s.data[i] || 0), 0);

        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: data.series.map((s) => ({
                    label: s.name,
                    data: s.data,
                    backgroundColor: data.locked.map((locked) => (locked ? s.colour : s.colour + '99')),
                    // Garis putih nipis memisahkan bahagian yang bertindan
                    borderColor: '#ffffff',
                    borderWidth: { top: 1 },
                    maxBarThickness: 30
                }))
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                onClick: (event, items) => {
                    const url = items.length ? data.urls[items[0].index] : null;
                    if (url) window.location.href = url;
                },
                onHover: (event, items) => {
                    event.native.target.style.cursor = items.length && data.urls[items[0].index] ? 'pointer' : 'default';
                },
                plugins: {
                    legend: {
                        ...bottomLegend,
                        // Warna petunjuk daripada siri, bukan daripada bar pertama yang mungkin pudar
                        labels: {
                            ...bottomLegend.labels,
                            generateLabels: (chart) => data.series.map((s, i) => ({
                                text: s.name,
                                fillStyle: s.colour,
                                strokeStyle: s.colour,
                                lineWidth: 0,
                                fontColor: bottomLegend.labels.color,
                                pointStyle: 'circle',
                                hidden: !chart.isDatasetVisible(i),
                                datasetIndex: i
                            }))
                        }
                    },
                    tooltip: {
                        ...chartTooltip,
                        filter: (item) => item.raw !== null,
                        callbacks: {
                            title: (items) => (items.length ? data.names[items[0].dataIndex] + (data.locked[items[0].dataIndex] ? '' : ' (belum dikunci)') : ''),
                            label: (item) => ` ${item.dataset.label}: ${tan(item.parsed.y)} tan`,
                            footer: (items) => (items.length ? `Jumlah: ${tan(total(items[0].dataIndex))} tan` : '')
                        }
                    }
                },
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { ...axisTicks, maxRotation: 0, autoSkipPadding: 8 } },
                    y: { stacked: true, beginAtZero: true, border: { display: false }, grid: gridStyle, ticks: { ...axisTicks, padding: 8, maxTicksLimit: 6 } }
                }
            }
        });
    });
}
