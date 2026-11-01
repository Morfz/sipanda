import './bootstrap';
import Chart from 'chart.js/auto';

window.Chart = Chart;

// Daftarkan komponen Alpine untuk grafik dashboard SPION
const registerSpionComponents = () => {
    if (typeof window.Alpine !== 'undefined' && !window.spionChartsRegistered) {
        window.spionChartsRegistered = true;
        window.Alpine.data('spionDashboardCharts', (config) => ({
            trendChart: null,
            unitChart: null,
            hoursChart: null,

            init() {
                this.$nextTick(() => {
                    this.initDailyTrendChart(config.dailyTrend);
                    this.initUnitChart(config.unitDistribution);
                    this.initBusiestHoursChart(config.busiestHours);
                });
            },

            initDailyTrendChart(trendData) {
                if (!window.Chart || !this.$refs.dailyTrendCanvas) return;
                
                const ctx = this.$refs.dailyTrendCanvas.getContext('2d');
                if (this.trendChart) this.trendChart.destroy();

                this.trendChart = new window.Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: trendData.labels,
                        datasets: [
                            {
                                label: 'Scan Masuk (IN)',
                                data: trendData.in,
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 2,
                                pointHoverRadius: 5
                            },
                            {
                                label: 'Scan Keluar (OUT)',
                                data: trendData.out,
                                borderColor: '#6366f1',
                                backgroundColor: 'rgba(99, 102, 241, 0.05)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 2,
                                pointHoverRadius: 5
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            },

            initUnitChart(unitData) {
                if (!window.Chart || !this.$refs.unitDistCanvas) return;
                
                const ctx = this.$refs.unitDistCanvas.getContext('2d');
                if (this.unitChart) this.unitChart.destroy();

                this.unitChart = new window.Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: unitData.labels,
                        datasets: [{
                            data: unitData.data,
                            backgroundColor: [
                                '#6366f1', // Indigo
                                '#10b981', // Emerald
                                '#f59e0b', // Amber
                                '#ec4899', // Pink
                                '#3b82f6', // Blue
                                '#8b5cf6'  // Purple
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 12,
                                    font: { size: 10 }
                                }
                            }
                        },
                        cutout: '65%'
                    }
                });
            },

            initBusiestHoursChart(hoursData) {
                if (!window.Chart || !this.$refs.busiestHoursCanvas) return;
                
                const ctx = this.$refs.busiestHoursCanvas.getContext('2d');
                if (this.hoursChart) this.hoursChart.destroy();

                this.hoursChart = new window.Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: hoursData.labels,
                        datasets: [{
                            label: 'Volume Scan',
                            data: hoursData.data,
                            backgroundColor: '#4f46e5',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        }));
    }
};

document.addEventListener('alpine:init', registerSpionComponents);
if (typeof window.Alpine !== 'undefined') {
    registerSpionComponents();
}
