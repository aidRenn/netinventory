document.addEventListener('DOMContentLoaded', function () {
    const dataEl = document.getElementById('dashboardChartData');
    if (!dataEl) {
        return;
    }

    let chartData;
    try {
        chartData = JSON.parse(dataEl.textContent || '{}');
    } catch (error) {
        console.error('Gagal membaca data grafik dashboard:', error);
        return;
    }

    const SVG_NS = 'http://www.w3.org/2000/svg';

    const subtitleMap = {
        lokasi: 'Sebaran perangkat berdasarkan lokasi.',
        merek: 'Sebaran perangkat berdasarkan merek.',
        jenis: 'Sebaran perangkat berdasarkan jenis.',
    };

    function formatNumber(num) {
        return (Number(num) || 0).toLocaleString('id-ID');
    }

    function formatPercent(value, total) {
        if (!total) {
            return '0%';
        }
        const pct = (value / total) * 100;
        return Number.isInteger(pct) ? pct + '%' : pct.toFixed(1).replace('.', ',') + '%';
    }

    function createSvgEl(tag, attrs) {
        const el = document.createElementNS(SVG_NS, tag);
        if (attrs) {
            Object.keys(attrs).forEach(function (key) {
                el.setAttribute(key, String(attrs[key]));
            });
        }
        return el;
    }

    // Tooltip tunggal
    const tooltip = document.createElement('div');
    tooltip.className = 'chart-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.setAttribute('aria-hidden', 'true');
    document.body.appendChild(tooltip);

    function showTooltip(clientX, clientY, title, detail) {
        tooltip.textContent = '';

        const titleEl = document.createElement('strong');
        titleEl.textContent = title;
        tooltip.appendChild(titleEl);

        if (detail) {
            const detailEl = document.createElement('span');
            detailEl.textContent = detail;
            tooltip.appendChild(detailEl);
        }

        tooltip.classList.add('is-visible');
        tooltip.setAttribute('aria-hidden', 'false');

        const rect = tooltip.getBoundingClientRect();
        const margin = 10;
        let left = clientX + 12;
        let top = clientY - rect.height - 10;

        if (left + rect.width > window.innerWidth - margin) {
            left = clientX - rect.width - 12;
        }
        if (left < margin) {
            left = margin;
        }
        if (top < margin) {
            top = clientY + 14;
        }

        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
    }

    function hideTooltip() {
        tooltip.classList.remove('is-visible');
        tooltip.setAttribute('aria-hidden', 'true');
    }

    window.addEventListener('scroll', hideTooltip, { passive: true });
    window.addEventListener('resize', hideTooltip);

    // =========================================
    // 1. DISTRIBUSI PERANGKAT (LOKASI / MEREK / JENIS - MAKS 5 BAR)
    // =========================================
    const distributionContainer = document.getElementById('distributionChart');
    const distributionSubtitle = document.getElementById('distributionSubtitle');
    const distributionTabs = document.querySelectorAll('.chart-tab[data-chart-key]');

    function renderDistributionChart(key) {
        if (!distributionContainer) {
            return;
        }

        const distributions = chartData.distributions || {};
        const items = Array.isArray(distributions[key]) ? distributions[key].slice(0, 5) : [];
        const total = Number(chartData.totalDevices) || items.reduce(function (sum, item) {
            return sum + (Number(item.value) || 0);
        }, 0);

        if (distributionSubtitle && subtitleMap[key]) {
            distributionSubtitle.textContent = subtitleMap[key];
        }

        hideTooltip();
        distributionContainer.textContent = '';

        if (items.length === 0 || total === 0) {
            const empty = document.createElement('div');
            empty.className = 'chart-empty';
            empty.textContent = 'Belum ada data perangkat untuk ditampilkan.';
            distributionContainer.appendChild(empty);
            return;
        }

        const maxVal = Math.max(1, ...items.map(function (item) {
            return Number(item.value) || 0;
        }));

        const list = document.createElement('div');
        list.className = 'dist-list';

        items.forEach(function (item) {
            const val = Number(item.value) || 0;
            const widthPct = val > 0 ? Math.max(3, (val / maxVal) * 100) : 0;
            const pctText = formatPercent(val, total);

            const row = document.createElement('div');
            row.className = 'dist-row' + (item.isOther ? ' is-other' : '');

            const meta = document.createElement('div');
            meta.className = 'dist-meta';

            const label = document.createElement('span');
            label.className = 'dist-label';
            label.textContent = item.label;

            const stat = document.createElement('span');
            stat.className = 'dist-stat';

            const countEl = document.createElement('strong');
            countEl.textContent = formatNumber(val);

            const pctEl = document.createElement('span');
            pctEl.textContent = pctText;

            stat.appendChild(countEl);
            stat.appendChild(pctEl);
            meta.appendChild(label);
            meta.appendChild(stat);

            const track = document.createElement('div');
            track.className = 'dist-track';

            const fill = document.createElement('div');
            fill.className = 'dist-fill';
            fill.style.width = widthPct + '%';

            track.appendChild(fill);
            row.appendChild(meta);
            row.appendChild(track);

            const detailText = formatNumber(val) + ' perangkat (' + pctText + ')';

            row.addEventListener('mouseenter', function (event) {
                showTooltip(event.clientX, event.clientY, item.label, detailText);
            });
            row.addEventListener('mousemove', function (event) {
                showTooltip(event.clientX, event.clientY, item.label, detailText);
            });
            row.addEventListener('mouseleave', hideTooltip);

            list.appendChild(row);
        });

        distributionContainer.appendChild(list);
    }

    distributionTabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = btn.getAttribute('data-chart-key');
            if (!key) {
                return;
            }

            distributionTabs.forEach(function (tab) {
                const isActive = tab === btn;
                tab.classList.toggle('is-active', isActive);
                tab.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });

            renderDistributionChart(key);
        });
    });

    // =========================================
    // 2. DONUT CHART - STATUS PERANGKAT (BESAR)
    // =========================================
    function renderStatusChart() {
        const container = document.getElementById('statusChart');
        if (!container) {
            return;
        }

        const items = Array.isArray(chartData.status) ? chartData.status : [];
        const total = items.reduce(function (sum, item) {
            return sum + (Number(item.value) || 0);
        }, 0);

        container.textContent = '';

        const size = 200;
        const center = size / 2;
        const radius = 81;
        const strokeWidth = 24;
        const circumference = 2 * Math.PI * radius;

        const layout = document.createElement('div');
        layout.className = 'donut-layout';

        const svgWrap = document.createElement('div');
        svgWrap.className = 'donut-wrap';

        const svg = createSvgEl('svg', {
            viewBox: '0 0 ' + size + ' ' + size,
            width: size,
            height: size,
            class: 'donut-svg',
            role: 'img',
            'aria-label': 'Grafik status perangkat',
        });

        svg.appendChild(createSvgEl('circle', {
            cx: center,
            cy: center,
            r: radius,
            fill: 'none',
            stroke: '#f1f5f9',
            'stroke-width': strokeWidth,
        }));

        const segments = [];
        const legendItems = [];

        if (total > 0) {
            const nonZeroCount = items.filter(function (item) {
                return (Number(item.value) || 0) > 0;
            }).length;

            const group = createSvgEl('g', {
                transform: 'rotate(-90 ' + center + ' ' + center + ')',
            });

            let offset = 0;

            items.forEach(function (item, idx) {
                const val = Number(item.value) || 0;
                if (val <= 0) {
                    return;
                }

                const segLen = (val / total) * circumference;
                const dashLen = nonZeroCount > 1 && segLen > 5 ? segLen - 3 : segLen;

                const circle = createSvgEl('circle', {
                    cx: center,
                    cy: center,
                    r: radius,
                    fill: 'none',
                    stroke: item.color || '#2563eb',
                    'stroke-width': strokeWidth,
                    'stroke-dasharray': dashLen + ' ' + circumference,
                    'stroke-dashoffset': -offset,
                    class: 'donut-segment',
                });

                group.appendChild(circle);
                segments.push({ idx: idx, el: circle, item: item });
                offset += segLen;
            });

            svg.appendChild(group);
        }

        const totalText = createSvgEl('text', {
            x: center,
            y: center + 1,
            'text-anchor': 'middle',
            class: 'donut-total-value',
        });
        totalText.textContent = formatNumber(total);

        const totalLabel = createSvgEl('text', {
            x: center,
            y: center + 19,
            'text-anchor': 'middle',
            class: 'donut-total-label',
        });
        totalLabel.textContent = 'Total';

        svg.appendChild(totalText);
        svg.appendChild(totalLabel);
        svgWrap.appendChild(svg);

        const legend = document.createElement('div');
        legend.className = 'donut-legend';

        items.forEach(function (item, idx) {
            const val = Number(item.value) || 0;
            const pctText = formatPercent(val, total);

            const row = document.createElement('div');
            row.className = 'donut-legend-item';

            const left = document.createElement('span');
            left.className = 'donut-legend-label';

            const dot = document.createElement('span');
            dot.className = 'donut-legend-dot';
            dot.style.backgroundColor = item.color || '#2563eb';

            const name = document.createElement('span');
            name.textContent = item.label;

            left.appendChild(dot);
            left.appendChild(name);

            const right = document.createElement('span');
            right.className = 'donut-legend-stat';

            const countEl = document.createElement('strong');
            countEl.textContent = formatNumber(val);

            const pctEl = document.createElement('span');
            pctEl.textContent = pctText;

            right.appendChild(countEl);
            right.appendChild(pctEl);

            row.appendChild(left);
            row.appendChild(right);
            legend.appendChild(row);
            legendItems.push({ idx: idx, el: row, item: item });
        });

        function highlight(activeIdx) {
            segments.forEach(function (s) {
                const isActive = s.idx === activeIdx;
                s.el.style.opacity = activeIdx === null || isActive ? '1' : '0.32';
                s.el.setAttribute('stroke-width', isActive ? String(strokeWidth + 4) : String(strokeWidth));
            });

            legendItems.forEach(function (l) {
                l.el.classList.toggle('is-active', l.idx === activeIdx);
            });
        }

        segments.forEach(function (s) {
            const val = Number(s.item.value) || 0;
            const detail = formatNumber(val) + ' perangkat (' + formatPercent(val, total) + ')';

            s.el.addEventListener('mouseenter', function (event) {
                highlight(s.idx);
                showTooltip(event.clientX, event.clientY, s.item.label, detail);
            });
            s.el.addEventListener('mousemove', function (event) {
                showTooltip(event.clientX, event.clientY, s.item.label, detail);
            });
            s.el.addEventListener('mouseleave', function () {
                highlight(null);
                hideTooltip();
            });
        });

        legendItems.forEach(function (l) {
            const val = Number(l.item.value) || 0;
            const detail = formatNumber(val) + ' perangkat (' + formatPercent(val, total) + ')';

            l.el.addEventListener('mouseenter', function (event) {
                if (val > 0) {
                    highlight(l.idx);
                }
                showTooltip(event.clientX, event.clientY, l.item.label, detail);
            });
            l.el.addEventListener('mousemove', function (event) {
                showTooltip(event.clientX, event.clientY, l.item.label, detail);
            });
            l.el.addEventListener('mouseleave', function () {
                highlight(null);
                hideTooltip();
            });
        });

        layout.appendChild(svgWrap);
        layout.appendChild(legend);
        container.appendChild(layout);
    }

    renderDistributionChart('lokasi');
    renderStatusChart();
});