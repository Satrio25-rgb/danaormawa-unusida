<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>
<title>{{ $title ?? 'DanaOrmawa UNUSIDA - Transparansi & Keuangan Ormawa' }}</title>
<link rel="preload" href="{{ asset('vendor/fonts/material-symbols-subset.woff2') }}" as="font" type="font/woff2" crossorigin/>
<link rel="preload" href="{{ asset('vendor/fonts/plus-jakarta-sans-4.woff2') }}" as="font" type="font/woff2" crossorigin/>
<link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet"/>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
window.DanaOrmawaCharts = {
    createSageStripePattern(ctx) {
        const patternCanvas = document.createElement('canvas');
        const size = 12;
        patternCanvas.width = size;
        patternCanvas.height = size;
        const pctx = patternCanvas.getContext('2d');
        pctx.fillStyle = '#9BC6AE';
        pctx.fillRect(0, 0, size, size);
        pctx.strokeStyle = 'rgba(255, 255, 255, 0.32)';
        pctx.lineWidth = 2;
        pctx.beginPath();
        pctx.moveTo(-2, size + 2);
        pctx.lineTo(size + 2, -2);
        pctx.moveTo(-2, 2);
        pctx.lineTo(2, -2);
        pctx.moveTo(size - 2, size + 2);
        pctx.lineTo(size + 2, size - 2);
        pctx.stroke();
        return ctx.createPattern(patternCanvas, 'repeat');
    },

    topPeakPillPlugin: {
        id: 'topPeakPill',
        afterDatasetsDraw(chart) {
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data || !meta.data.length) return;
            const values = chart.data.datasets[0].data || [];
            const percentages = chart.data.datasets[0].percentages || [];
            let maxIdx = 0;
            let maxVal = -Infinity;
            values.forEach((v, idx) => {
                if (Number(v) > maxVal) {
                    maxVal = Number(v);
                    maxIdx = idx;
                }
            });
            if (maxVal <= 0) return;

            const bar = meta.data[maxIdx];
            if (!bar) return;

            const pct = percentages[maxIdx] !== undefined ? Number(percentages[maxIdx]) : maxVal;
            const text = (pct > 0 ? '+' : '') + pct.toFixed(1) + '%';

            const ctx = chart.ctx;
            ctx.save();
            ctx.font = '700 11px "Plus Jakarta Sans", Inter, sans-serif';
            const textWidth = ctx.measureText(text).width;
            const padX = 10;
            const pillW = textWidth + padX * 2;
            const pillH = 24;
            const x = bar.x - pillW / 2;
            const y = Math.max(6, bar.y - pillH - 10);

            // Draw rounded dark-emerald pill
            ctx.fillStyle = '#074D2A';
            ctx.beginPath();
            const r = 12;
            ctx.moveTo(x + r, y);
            ctx.lineTo(x + pillW - r, y);
            ctx.quadraticCurveTo(x + pillW, y, x + pillW, y + r);
            ctx.lineTo(x + pillW, y + pillH - r);
            ctx.quadraticCurveTo(x + pillW, y + pillH, x + pillW - r, y + pillH);
            ctx.lineTo(x + r, y + pillH);
            ctx.quadraticCurveTo(x, y + pillH, x, y + pillH - r);
            ctx.lineTo(x, y + r);
            ctx.quadraticCurveTo(x, y, x + r, y);
            ctx.closePath();
            ctx.fill();

            // Tiny pointer triangle
            ctx.beginPath();
            ctx.moveTo(bar.x - 4, y + pillH - 1);
            ctx.lineTo(bar.x + 4, y + pillH - 1);
            ctx.lineTo(bar.x, y + pillH + 4);
            ctx.closePath();
            ctx.fill();

            // Pill text
            ctx.fillStyle = '#FFFFFF';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(text, bar.x, y + pillH / 2 + 0.5);
            ctx.restore();
        }
    },

    renderCapsuleBarChart(canvasId, series, options = {}) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return null;
        const ctx = canvas.getContext('2d');
        const stripePattern = this.createSageStripePattern(ctx);

        const buildDataset = (items) => {
            const values = items.map(i => Number(i.value || 0));
            const maxVal = Math.max(...values, 0);
            const maxIdx = values.findIndex(v => v === maxVal && v > 0);
            return {
                label: options.label || 'Serapan',
                data: values,
                percentages: items.map(i => Number(i.persentase ?? i.value ?? 0)),
                rawItems: items,
                backgroundColor: values.map((_, idx) => idx === maxIdx ? '#0E8A4E' : stripePattern),
                hoverBackgroundColor: values.map((_, idx) => idx === maxIdx ? '#0B703F' : '#82B69A'),
                borderRadius: 20,
                borderSkipped: false,
                barPercentage: 0.62,
                categoryPercentage: 0.78,
                maxBarThickness: 46,
            };
        };

        const chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: series.map(i => i.label),
                datasets: [buildDataset(series)]
            },
            plugins: [this.topPeakPillPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 36, left: 4, right: 4, bottom: 0 } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleFont: { family: 'Plus Jakarta Sans', weight: '700', size: 12 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        padding: 12,
                        cornerRadius: 14,
                        displayColors: false,
                        callbacks: {
                            label: (ctx) => {
                                const item = ctx.dataset.rawItems?.[ctx.dataIndex];
                                if (options.valueType === 'percent') {
                                    return `Serapan: ${Number(ctx.raw).toFixed(1)}%`;
                                }
                                const rp = 'Rp ' + Number(ctx.raw).toLocaleString('id-ID');
                                const pct = item?.persentase !== undefined ? ` (${Number(item.persentase).toFixed(1)}%)` : '';
                                return `Realisasi: ${rp}${pct}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#64748B',
                            font: { family: 'Plus Jakarta Sans', size: 12, weight: '600' },
                            padding: 8
                        }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(148, 163, 184, 0.14)', drawTicks: false },
                        ticks: {
                            color: '#94A3B8',
                            font: { family: 'Plus Jakarta Sans', size: 11, weight: '500' },
                            padding: 8,
                            maxTicksLimit: 5,
                            callback: (val) => {
                                if (options.valueType === 'percent') return val + '%';
                                if (val >= 1000000) return 'Rp ' + (val / 1000000).toFixed(1) + ' Jt';
                                if (val >= 1000) return 'Rp ' + Math.round(val / 1000) + ' Rb';
                                return 'Rp ' + val;
                            }
                        }
                    }
                }
            }
        });

        chart.updateSeries = (newItems, newValueType = options.valueType) => {
            options.valueType = newValueType;
            chart.data.labels = newItems.map(i => i.label);
            chart.data.datasets = [buildDataset(newItems)];
            chart.update();
        };

        return chart;
    },

    renderAreaSparkline(canvasId, points) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return null;
        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, canvas.parentElement?.clientHeight || 110);
        gradient.addColorStop(0, 'rgba(14, 138, 78, 0.24)');
        gradient.addColorStop(1, 'rgba(14, 138, 78, 0.0)');

        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: points.map(p => p.label),
                datasets: [{
                    data: points.map(p => Number(p.value || 0)),
                    borderColor: '#0E8A4E',
                    borderWidth: 2.5,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.44,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#0E8A4E',
                    pointHoverBorderColor: '#FFFFFF',
                    pointHoverBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 12,
                        displayColors: false,
                        callbacks: {
                            label: (c) => 'Rp ' + Number(c.raw).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    x: { display: false },
                    y: { display: false, beginAtZero: true }
                }
            }
        });
    }
};
</script>
