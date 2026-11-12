import './bootstrap';
import Chart from 'chart.js/auto';

window.Chart = Chart;

// Daftarkan komponen Alpine untuk grafik dashboard SIPANDA (Pulau JS Terisolasi / Non-Livewire)
const registerSipandaComponents = () => {
    if (typeof window.Alpine !== 'undefined' && !window.sipandaChartsRegistered) {
        window.sipandaChartsRegistered = true;

        const chartsData = () => {
            // Variabel Chart.js disimpan di tingkat closure (NON-REAKTIF),
            // TIDAK pernah disimpan di 'this' agar tidak dibungkus oleh ES6 Reactive Proxy Alpine.js!
            let trendChartInstance = null;
            let unitChartInstance = null;
            let hoursChartInstance = null;
            let pollTimer = null;

            return {
                loading: true,
                error: false,
                errorMessage: '',
                emptyTrend: false,
                emptyUnits: false,
                emptyHours: false,

                init() {
                    this.fetchData();

                    // Polling data tiap 30 detik secara mandiri dari rute JSON
                    pollTimer = setInterval(() => {
                        this.fetchData(true);
                    }, 30000);
                },

                destroy() {
                    if (pollTimer) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    if (trendChartInstance) {
                        trendChartInstance.destroy();
                        trendChartInstance = null;
                    }
                    if (unitChartInstance) {
                        unitChartInstance.destroy();
                        unitChartInstance = null;
                    }
                    if (hoursChartInstance) {
                        hoursChartInstance.destroy();
                        hoursChartInstance = null;
                    }
                },

                async fetchData(isSilent = false) {
                    if (!isSilent) {
                        this.loading = true;
                        this.error = false;
                        this.errorMessage = '';
                    }

                    try {
                        const response = await fetch('/dashboard/charts-data', {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }

                        const data = await response.json();
                        this.renderOrUpdate(data);
                        this.loading = false;
                        this.error = false;
                    } catch (err) {
                        console.error('Gagal mengambil data grafik dashboard:', err);
                        if (!isSilent) {
                            this.loading = false;
                            this.error = true;
                            this.errorMessage = 'Data grafik gagal dimuat. Coba lagi.';
                        }
                    }
                },

                renderOrUpdate(data) {
                    const trend = data.trend || { labels: [], masuk: [], keluar: [] };
                    const units = data.units || { labels: [], values: [] };
                    const hours = data.hours || { labels: [], values: [] };

                    // Evaluasi apakah data benar-benar ada atau kosong (semua 0)
                    const hasTrendData = (trend.masuk && trend.masuk.some(v => v > 0)) ||
                                         (trend.keluar && trend.keluar.some(v => v > 0));
                    const hasUnitsData = units.values && units.values.some(v => v > 0);
                    const hasHoursData = hours.values && hours.values.some(v => v > 0);

                    this.emptyTrend = !hasTrendData;
                    this.emptyUnits = !hasUnitsData;
                    this.emptyHours = !hasHoursData;

                    this.$nextTick(() => {
                        if (hasTrendData) {
                            this.renderTrend(trend);
                        } else if (trendChartInstance) {
                            trendChartInstance.destroy();
                            trendChartInstance = null;
                        }

                        if (hasUnitsData) {
                            this.renderUnits(units);
                        } else if (unitChartInstance) {
                            unitChartInstance.destroy();
                            unitChartInstance = null;
                        }

                        if (hasHoursData) {
                            this.renderHours(hours);
                        } else if (hoursChartInstance) {
                            hoursChartInstance.destroy();
                            hoursChartInstance = null;
                        }
                    });
                },

                renderTrend(trend) {
                    const canvas = this.$refs.dailyTrendCanvas;
                    if (!canvas || !window.Chart) return;

                    if (trendChartInstance) {
                        trendChartInstance.data.labels = trend.labels || [];
                        if (trendChartInstance.data.datasets[0]) {
                            trendChartInstance.data.datasets[0].data = trend.masuk || [];
                        }
                        if (trendChartInstance.data.datasets[1]) {
                            trendChartInstance.data.datasets[1].data = trend.keluar || [];
                        }
                        trendChartInstance.update('none');
                        return;
                    }

                    // Hancurkan instance lama jika ada pada canvas sebelum membuat baru
                    window.Chart.getChart(canvas)?.destroy();

                    const ctx = canvas.getContext('2d');
                    trendChartInstance = new window.Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: trend.labels,
                            datasets: [
                                {
                                    label: 'Scan Masuk (IN)',
                                    data: trend.masuk,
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
                                    data: trend.keluar,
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

                renderUnits(units) {
                    const canvas = this.$refs.unitDistCanvas;
                    if (!canvas || !window.Chart) return;

                    if (unitChartInstance) {
                        unitChartInstance.data.labels = units.labels || [];
                        if (unitChartInstance.data.datasets[0]) {
                            unitChartInstance.data.datasets[0].data = units.values || [];
                        }
                        unitChartInstance.update('none');
                        return;
                    }

                    window.Chart.getChart(canvas)?.destroy();

                    const ctx = canvas.getContext('2d');
                    unitChartInstance = new window.Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: units.labels,
                            datasets: [{
                                data: units.values,
                                backgroundColor: [
                                    '#6366f1', '#10b981', '#f59e0b', '#ec4899', '#3b82f6', '#8b5cf6', '#14b8a6'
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

                renderHours(hours) {
                    const canvas = this.$refs.busiestHoursCanvas;
                    if (!canvas || !window.Chart) return;

                    if (hoursChartInstance) {
                        hoursChartInstance.data.labels = hours.labels || [];
                        if (hoursChartInstance.data.datasets[0]) {
                            hoursChartInstance.data.datasets[0].data = hours.values || [];
                        }
                        hoursChartInstance.update('none');
                        return;
                    }

                    window.Chart.getChart(canvas)?.destroy();

                    const ctx = canvas.getContext('2d');
                    hoursChartInstance = new window.Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: hours.labels,
                            datasets: [{
                                label: 'Volume Scan',
                                data: hours.values,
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
            };
        };

        window.Alpine.data('sipandaDashboardCharts', chartsData);
        window.Alpine.data('spionDashboardCharts', chartsData); // Kompatibilitas alias
    }
};

document.addEventListener('alpine:init', registerSipandaComponents);
if (typeof window.Alpine !== 'undefined') {
    registerSipandaComponents();
}
