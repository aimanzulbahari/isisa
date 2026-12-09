import { showEmptyChart, chartData } from './chart-defaults.js';

/**
 * Carta pai: status permohonan
 */
export function initStatusPie() {
    const pieCanvas = document.getElementById('isisaStatusPie');
    if (pieCanvas && typeof Chart !== 'undefined' && !showEmptyChart(pieCanvas)) {
        const real = chartData(pieCanvas);
        new Chart(pieCanvas.getContext('2d'), {
            type: 'pie',
            data: {
                labels: real?.labels ?? ['Diluluskan', 'Semakan', 'Perlu Tindakan'],
                datasets: [{
                    data: real?.values ?? [964, 142, 48],
                    // Data sebenar: Diluluskan, Dalam Proses, Tidak Diluluskan
                    backgroundColor: real ? ['#386641', '#e9c46a', '#b3402f'] : ['#386641', '#a7c957', '#e9c46a'],
                    borderColor: '#ffffff',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 16,
                            color: '#5c6b5e',
                            font: {
                                family: "'Inter', sans-serif",
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1b261d',
                        padding: 10,
                        cornerRadius: 10
                    }
                }
            }
        });
    }
}
