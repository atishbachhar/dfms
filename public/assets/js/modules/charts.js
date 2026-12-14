(function () {
    'use strict';

    if (!window.Chart || !window.DFMS_DASHBOARD) {
        return;
    }

    const data = window.DFMS_DASHBOARD;

    const milkCanvas = document.getElementById('milkTrendChart');
    if (milkCanvas && data.milkTrend) {
        new window.Chart(milkCanvas, {
            type: 'line',
            data: {
                labels: data.milkTrend.labels,
                datasets: [{
                    label: data.labels && data.labels.litres ? data.labels.litres : 'Litres',
                    data: data.milkTrend.values,
                    borderColor: '#166534',
                    backgroundColor: 'rgba(22, 101, 52, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: '#166534'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const incomeCanvas = document.getElementById('incomeExpenseChart');
    if (incomeCanvas && data.incomeExpense) {
        new window.Chart(incomeCanvas, {
            type: 'doughnut',
            data: {
                labels: data.incomeExpense.labels,
                datasets: [{
                    data: data.incomeExpense.values,
                    backgroundColor: ['#16a34a', '#f59e0b'],
                    borderWidth: 0,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } }
                }
            }
        });
    }
})();
