/**
 * Konfigurasi Visualisasi Grafik menggunakan Chart.js
 * Software Quality Metrics Analyzer
 */

// Konfigurasi Warna Tema
const chartColors = {
    cyan: 'rgba(6, 182, 212, 0.85)',
    cyanFill: 'rgba(6, 182, 212, 0.2)',
    blue: 'rgba(59, 130, 246, 0.85)',
    blueFill: 'rgba(59, 130, 246, 0.2)',
    purple: 'rgba(99, 102, 241, 0.85)',
    purpleFill: 'rgba(99, 102, 241, 0.2)',
    magenta: 'rgba(217, 70, 239, 0.85)',
    magentaFill: 'rgba(217, 70, 239, 0.2)',
    green: 'rgba(16, 185, 129, 0.85)',
    greenFill: 'rgba(16, 185, 129, 0.2)',
    yellow: 'rgba(234, 179, 8, 0.85)',
    yellowFill: 'rgba(234, 179, 8, 0.2)',
    red: 'rgba(239, 68, 68, 0.85)',
    redFill: 'rgba(239, 68, 68, 0.2)',
    gridColor: 'rgba(255, 255, 255, 0.05)',
    textColor: '#9ca3af'
};

/**
 * Inisialisasi Radar Chart untuk Detail Analisis — Modern Redesign
 */
function initRadarChart(canvasId, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return null;

    // Normalisasi nilai agar grafik radar seimbang secara proporsional
    const normLOC        = Math.min(100, (data.loc        / 150)   * 100);
    const normComplexity = Math.min(100, (data.complexity / 25)    * 100);
    const normDifficulty = Math.min(100, (data.difficulty / 40)    * 100);
    const normVolume     = Math.min(100, (data.volume     / 3000)  * 100);
    const normEffort     = Math.min(100, (data.effort     / 50000) * 100);

    return new Chart(ctx, {
        type: 'radar',
        data: {
            labels: ['LOC', 'Complexity', 'Difficulty', 'Volume', 'Effort'],
            datasets: [
                {
                    label: 'Kode Anda',
                    data: [normLOC, normComplexity, normDifficulty, normVolume, normEffort],
                    backgroundColor: 'rgba(6, 182, 212, 0.15)',
                    borderColor:     'rgba(6, 182, 212, 0.9)',
                    borderWidth: 2.5,
                    pointBackgroundColor: 'rgba(6, 182, 212, 1)',
                    pointBorderColor:     '#1e293b',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: 'rgba(6, 182, 212, 1)'
                },
                {
                    label: 'Zona Ideal',
                    data: [40, 40, 40, 40, 40],
                    backgroundColor: 'rgba(16, 185, 129, 0.07)',
                    borderColor:     'rgba(16, 185, 129, 0.45)',
                    borderWidth: 1.5,
                    borderDash: [6, 4],
                    pointRadius: 0,
                    pointHoverRadius: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800, easing: 'easeInOutQuart' },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#94a3b8',
                        font: { family: 'Outfit', size: 12 },
                        padding: 24,
                        usePointStyle: true,
                        pointStyleWidth: 18
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    titleColor: '#e2e8f0',
                    bodyColor: '#94a3b8',
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            return ` ${context.dataset.label}: ${context.raw.toFixed(1)}%`;
                        }
                    }
                }
            },
            scales: {
                r: {
                    min: 0,
                    max: 100,
                    angleLines: { color: 'rgba(255, 255, 255, 0.08)' },
                    grid:        { color: 'rgba(255, 255, 255, 0.08)' },
                    pointLabels: {
                        color: '#cbd5e1',
                        font: { family: 'Outfit', size: 12, weight: '500' }
                    },
                    ticks: {
                        display: false,
                        stepSize: 20,
                        backdropColor: 'transparent'
                    }
                }
            }
        }
    });
}


/**
 * Inisialisasi Pie Chart Distribusi Kompleksitas di Dashboard
 */
function initComplexityPieChart(canvasId, statistics) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return null;

    return new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Kualitas Baik (Complexity ≤ 10)', 'Kualitas Sedang (11-20)', 'Kualitas Rendah (> 20)'],
            datasets: [{
                data: [statistics.baik, statistics.sedang, statistics.rendah],
                backgroundColor: [chartColors.cyan, chartColors.yellow, chartColors.red],
                borderColor: chartColors.bgsecondary,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: chartColors.textColor,
                        padding: 15,
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            }
        }
    });
}

/**
 * Inisialisasi Dual-Axis Bar Chart (LOC vs Complexity History)
 */
function initLOCVsComplexityChart(canvasId, historyList) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return null;

    // Ambil maksimal 10 riwayat terakhir
    const sortedList = [...historyList].reverse().slice(0, 10);
    const labels = sortedList.map(item => item.filename);
    const locData = sortedList.map(item => item.loc);
    const complexityData = sortedList.map(item => item.complexity);

    return new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Lines of Code (LOC)',
                    data: locData,
                    backgroundColor: chartColors.blue,
                    borderColor: 'transparent',
                    yAxisID: 'yLoc',
                    borderRadius: 6
                },
                {
                    label: 'Complexity',
                    data: complexityData,
                    type: 'line',
                    borderColor: chartColors.magenta,
                    backgroundColor: chartColors.magentaFill,
                    borderWidth: 3,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: chartColors.magenta,
                    yAxisID: 'yComp',
                    fill: false,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { color: chartColors.textColor }
                }
            },
            scales: {
                x: {
                    grid: { color: chartColors.gridColor },
                    ticks: { color: chartColors.textColor }
                },
                yLoc: {
                    type: 'linear',
                    position: 'left',
                    grid: { color: chartColors.gridColor },
                    ticks: { color: chartColors.textColor },
                    title: {
                        display: true,
                        text: 'Lines of Code (LOC)',
                        color: chartColors.textColor
                    }
                },
                yComp: {
                    type: 'linear',
                    position: 'right',
                    grid: { drawOnChartArea: false }, // Jangan tumpuk grid line
                    ticks: { color: chartColors.textColor },
                    title: {
                        display: true,
                        text: 'Complexity Score',
                        color: chartColors.textColor
                    }
                }
            }
        }
    });
}
