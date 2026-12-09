import { chartFont, chartTooltip, bottomLegend, showEmptyChart, chartData } from './chart-defaults.js';

/**
 * Carta radar
 */
export function initRadar() {
    const radarCanvas = document.getElementById('isisaRadar');
    if (radarCanvas && typeof Chart !== 'undefined' && !showEmptyChart(radarCanvas)) {
        const real = chartData(radarCanvas);
        const series = real?.series ?? [
            { label: '2025', values: [62, 70, 66, 58, 64, 60] },
            { label: '2026', values: [82, 88, 80, 86, 76, 84] }
        ];
        // Tahun lepas (kuning) dan tahun semasa (hijau)
        const colors = [
            { borderColor: '#c9a227', backgroundColor: 'rgba(233, 196, 106, 0.25)', pointBorderColor: '#c9a227' },
            { borderColor: '#386641', backgroundColor: 'rgba(56, 102, 65, 0.2)', pointBorderColor: '#386641' }
        ];
        new Chart(radarCanvas.getContext('2d'), {
            type: 'radar',
            data: {
                labels: real?.labels ?? ['Kelajuan', 'Ketepatan', 'Pematuhan', 'Kepuasan', 'Kapasiti', 'Responsif'],
                datasets: series.map((item, i) => ({
                    label: item.label,
                    data: item.values,
                    ...colors[i],
                    pointBackgroundColor: '#ffffff',
                    borderWidth: 2
                }))
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: bottomLegend,
                    tooltip: chartTooltip
                },
                scales: {
                    r: {
                        min: 0,
                        // Data sebenar: had mengikut nilai tertinggi
                        ...(real ? {} : { max: 100 }),
                        ticks: {
                            display: false,
                            ...(real ? { maxTicksLimit: 5 } : { stepSize: 25 })
                        },
                        grid: {
                            color: '#e4e9e2'
                        },
                        angleLines: {
                            color: '#e4e9e2'
                        },
                        pointLabels: {
                            color: '#5c6b5e',
                            font: {
                                ...chartFont,
                                weight: '500'
                            }
                        }
                    }
                }
            }
        });
    }
}
