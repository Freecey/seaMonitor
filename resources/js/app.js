import './bootstrap';
import { Chart } from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('type');
    const keywordField = document.getElementById('keyword-field');
    const portField = document.getElementById('port-field');
    const httpCodeField = document.getElementById('http-code-field');
    const targetLabel = document.getElementById('target-label');
    const targetInput = document.getElementById('target');

    function updateMonitorFormFields() {
        const type = typeSelect?.value ?? 'http';
        if (keywordField) {
            keywordField.style.display = type === 'keyword' ? '' : 'none';
        }
        if (portField) {
            portField.style.display = type === 'port' ? '' : 'none';
        }
        if (httpCodeField) {
            httpCodeField.style.display = (type === 'http' || type === 'keyword') ? '' : 'none';
        }
        if (targetLabel) {
            if (type === 'http' || type === 'keyword') {
                targetLabel.textContent = 'URL';
            } else if (type === 'ping') {
                targetLabel.textContent = 'Hôte (nom ou IP)';
            } else {
                targetLabel.textContent = 'Hôte (nom ou IP)';
            }
        }
        if (targetInput) {
            targetInput.placeholder = (type === 'http' || type === 'keyword') ? 'https://example.com' : 'example.com';
            targetInput.type = (type === 'http' || type === 'keyword') ? 'url' : 'text';
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', updateMonitorFormFields);
        updateMonitorFormFields();
    }

    const notifyCertExpiry = document.getElementById('notify_cert_expiry');
    const certExpiryDaysWrapper = document.getElementById('cert-expiry-days-wrapper');
    if (notifyCertExpiry && certExpiryDaysWrapper) {
        const toggleCertExpiryDays = () => {
            certExpiryDaysWrapper.style.display = notifyCertExpiry.checked ? '' : 'none';
        };
        notifyCertExpiry.addEventListener('change', toggleCertExpiryDays);
        toggleCertExpiryDays();
    }

    const chartData24hEl = document.getElementById('monitor-chart-data-24h');
    const chartData7dEl = document.getElementById('monitor-chart-data-7d');
    const monitorChartEl = document.getElementById('monitor-response-chart');
    if ((chartData24hEl || chartData7dEl) && monitorChartEl) {
        try {
            const data24h = chartData24hEl ? JSON.parse(chartData24hEl.textContent) : [];
            const data7d = chartData7dEl ? JSON.parse(chartData7dEl.textContent) : [];
            const has24h = data24h.length > 0;
            const has7d = data7d.length > 0;
                const isDark = document.documentElement.classList.contains('dark');
                const labelColor = isDark ? '#D4D4D4' : '#4b5563';
                const gridColor = isDark ? '#3E3E3A' : '#e3e3e0';
                const formatTime = (iso) => new Date(iso).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                const formatDateTime = (iso) => new Date(iso).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
                let currentRange = has24h ? '24h' : (has7d ? '7d' : '24h');
                const chartDataState = { data: currentRange === '24h' ? data24h : data7d };
                const labelFormat = currentRange === '24h' ? formatTime : formatDateTime;
                const chart = new Chart(monitorChartEl, {
                    type: 'line',
                    data: {
                        labels: chartDataState.data.map((d) => labelFormat(d.at)),
                        datasets: [{
                            label: 'Temps (ms)',
                            data: chartDataState.data.map((d) => d.ms ?? (d.status === 'up' ? 0 : null)),
                            borderWidth: 2,
                            fill: true,
                            segment: {
                                borderColor: (ctx) => (chartDataState.data[ctx.p1DataIndex]?.status === 'up' ? '#22c55e' : '#ef4444'),
                            },
                            spanGaps: true,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                ticks: { color: labelColor, maxTicksLimit: currentRange === '24h' ? 10 : 12 },
                                grid: { color: gridColor },
                            },
                            y: {
                                beginAtZero: true,
                                ticks: { color: labelColor },
                                grid: { color: gridColor },
                                title: { display: true, text: 'ms', color: labelColor },
                            },
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => {
                                        const d = chartDataState.data[ctx.dataIndex];
                                        return d ? `${d.status === 'up' ? 'Up' : 'Down'}${d.ms != null ? ` · ${d.ms} ms` : ''}` : '';
                                    },
                                },
                            },
                        },
                    },
                });
                const btn24h = document.getElementById('chart-range-24h');
                const btn7d = document.getElementById('chart-range-7d');
                const setActiveBtn = (range) => {
                    currentRange = range;
                    const active = range === '24h';
                    if (btn24h) {
                        btn24h.classList.toggle('bg-[#1b1b18]', active);
                        btn24h.classList.toggle('dark:bg-[#3E3E3A]', active);
                        btn24h.classList.toggle('text-white', active);
                        btn24h.classList.toggle('text-[#4b5563]', !active);
                        btn24h.classList.toggle('dark:text-[#D4D4D4]', !active);
                    }
                    if (btn7d) {
                        btn7d.classList.toggle('bg-[#1b1b18]', !active);
                        btn7d.classList.toggle('dark:bg-[#3E3E3A]', !active);
                        btn7d.classList.toggle('text-white', !active);
                        btn7d.classList.toggle('text-[#4b5563]', active);
                        btn7d.classList.toggle('dark:text-[#D4D4D4]', active);
                    }
                };
                const applyData = (range) => {
                    const src = range === '24h' ? data24h : data7d;
                    chartDataState.data = src;
                    const fmt = range === '24h' ? formatTime : formatDateTime;
                    chart.data.labels = src.map((d) => fmt(d.at));
                    chart.data.datasets[0].data = src.map((d) => d.ms ?? (d.status === 'up' ? 0 : null));
                    chart.options.scales.x.ticks.maxTicksLimit = range === '24h' ? 10 : 12;
                    chart.update();
                };
                if (btn24h && has24h) {
                    btn24h.addEventListener('click', () => {
                        setActiveBtn('24h');
                        applyData('24h');
                    });
                }
                if (btn7d && has7d) {
                    btn7d.addEventListener('click', () => {
                        setActiveBtn('7d');
                        applyData('7d');
                    });
                }
                if (!has24h && has7d) {
                    setActiveBtn('7d');
                }
                if (!has24h && !has7d) {
                    btn24h?.setAttribute('disabled', 'true');
                    btn7d?.setAttribute('disabled', 'true');
                }
        } catch (e) {
            console.warn('Monitor chart init failed', e);
        }
    }

    // Group uptime history chart (status over time: up / degraded / down)
    const groupChartEl = document.getElementById('group-uptime-chart');
    const groupData24hEl = document.getElementById('group-chart-data-24h');
    const groupData7dEl = document.getElementById('group-chart-data-7d');
    if (groupChartEl && (groupData24hEl || groupData7dEl)) {
        try {
            const data24h = groupData24hEl ? JSON.parse(groupData24hEl.textContent) : [];
            const data7d = groupData7dEl ? JSON.parse(groupData7dEl.textContent) : [];
            const has24h = data24h.length > 0;
            const has7d = data7d.length > 0;
            if (has24h || has7d) {
                const statusToY = (s) => (s === 'up' ? 1 : s === 'degraded' ? 0.5 : 0);
                const isDark = document.documentElement.classList.contains('dark');
                const labelColor = isDark ? '#D4D4D4' : '#4b5563';
                const gridColor = isDark ? '#3E3E3A' : '#e3e3e0';
                const formatTime = (iso) => new Date(iso).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                const formatDateTime = (iso) => new Date(iso).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
                const segmentColor = (s) => (s === 'up' ? '#22c55e' : s === 'degraded' ? '#f59e0b' : '#ef4444');
                let currentRange = has24h ? '24h' : '7d';
                const groupChartDataState = { data: currentRange === '24h' ? data24h : data7d };
                const labelFormat = currentRange === '24h' ? formatTime : formatDateTime;
                const groupChart = new Chart(groupChartEl, {
                    type: 'line',
                    data: {
                        labels: groupChartDataState.data.map((d) => labelFormat(d.at)),
                        datasets: [{
                            label: 'Statut',
                            data: groupChartDataState.data.map((d) => statusToY(d.status)),
                            borderWidth: 2,
                            fill: true,
                            segment: {
                                borderColor: (ctx) => segmentColor(groupChartDataState.data[ctx.p1DataIndex]?.status || 'unknown'),
                            },
                            spanGaps: true,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                ticks: { color: labelColor, maxTicksLimit: currentRange === '24h' ? 10 : 12 },
                                grid: { color: gridColor },
                            },
                            y: {
                                min: 0,
                                max: 1,
                                ticks: {
                                    color: labelColor,
                                    stepSize: 0.5,
                                    callback: (v) => (v === 1 ? 'Up' : v === 0.5 ? 'Dégradé' : 'Down'),
                                },
                                grid: { color: gridColor },
                            },
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => {
                                        const d = groupChartDataState.data[ctx.dataIndex];
                                        if (!d) return '';
                                        const label = d.status === 'up' ? 'Up' : d.status === 'degraded' ? 'Dégradé' : 'Down';
                                        return `${label} (${d.up ?? 0} up, ${d.down ?? 0} down)`;
                                    },
                                },
                            },
                        },
                    },
                });
                const gBtn24h = document.getElementById('group-chart-range-24h');
                const gBtn7d = document.getElementById('group-chart-range-7d');
                const setActiveGroupBtn = (range) => {
                    currentRange = range;
                    const active = range === '24h';
                    if (gBtn24h) {
                        gBtn24h.classList.toggle('bg-[#1b1b18]', active);
                        gBtn24h.classList.toggle('dark:bg-[#3E3E3A]', active);
                        gBtn24h.classList.toggle('text-white', active);
                        gBtn24h.classList.toggle('text-[#4b5563]', !active);
                        gBtn24h.classList.toggle('dark:text-[#D4D4D4]', !active);
                    }
                    if (gBtn7d) {
                        gBtn7d.classList.toggle('bg-[#1b1b18]', !active);
                        gBtn7d.classList.toggle('dark:bg-[#3E3E3A]', !active);
                        gBtn7d.classList.toggle('text-white', !active);
                        gBtn7d.classList.toggle('text-[#4b5563]', active);
                        gBtn7d.classList.toggle('dark:text-[#D4D4D4]', active);
                    }
                };
                const applyGroupData = (range) => {
                    const src = range === '24h' ? data24h : data7d;
                    groupChartDataState.data = src;
                    const fmt = range === '24h' ? formatTime : formatDateTime;
                    groupChart.data.labels = src.map((d) => fmt(d.at));
                    groupChart.data.datasets[0].data = src.map((d) => statusToY(d.status));
                    groupChart.options.scales.x.ticks.maxTicksLimit = range === '24h' ? 10 : 12;
                    groupChart.update();
                };
                if (gBtn24h && has24h) {
                    gBtn24h.addEventListener('click', () => {
                        setActiveGroupBtn('24h');
                        applyGroupData('24h');
                    });
                }
                if (gBtn7d && has7d) {
                    gBtn7d.addEventListener('click', () => {
                        setActiveGroupBtn('7d');
                        applyGroupData('7d');
                    });
                }
                if (!has24h && has7d) {
                    setActiveGroupBtn('7d');
                }
            }
        } catch (e) {
            console.warn('Group uptime chart init failed', e);
        }
    }
});
