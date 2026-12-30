/* =========================================================
   ADMIN-CHARTS.JS - Chart.js setup. Data comes from window.HMS_DATA (set in the page).
   ========================================================= */
(function () {
  'use strict';
  if (!window.Chart) return;
  // The page either embeds the data (HMS_DATA) or gives an endpoint (HMS_DATA_URL) that we fetch.
  if (window.HMS_DATA) return draw(window.HMS_DATA);
  if (window.HMS_DATA_URL) jQuery.getJSON(window.HMS_DATA_URL).done(draw);

  function draw(D) {
  const C = { navy: '#0f1f3d', navy2: '#1f3868', gold: '#c9a24d', goldL: '#e2c688', green: '#2e8b57', red: '#c0392b', blue: '#2a6fb0', grey: '#6b7388' };
  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
  const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';
  const palette = () => isDark() ? { text: '#8d97b0', grid: '#232e47', surface: '#131b2e', tip: '#1f2b47' } : { text: C.grey, grid: '#eef0f5', surface: '#ffffff', tip: '#0f1f3d' };
  let T = palette();
  Chart.defaults.color = T.text;
  Chart.defaults.borderColor = T.grid;
  Chart.defaults.font.size = 12;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.legend.labels.padding = 16;
  Object.assign(Chart.defaults.plugins.tooltip, { backgroundColor: T.tip, padding: 12, cornerRadius: 10, boxPadding: 6, titleFont: { weight: '600' }, displayColors: true });
  const fade = (rgb) => (ctx) => { const a = ctx.chart.chartArea; if (!a) return 'rgba(' + rgb + ',.12)'; const g = ctx.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom); g.addColorStop(0, 'rgba(' + rgb + ',.28)'); g.addColorStop(1, 'rgba(' + rgb + ',0)'); return g; };
  const money = (v) => '$' + Number(v).toLocaleString();
  const el = (id) => document.getElementById(id);
  const base = { responsive: true, maintainAspectRatio: false };

  if (el('revenueChart') && (D.revenue_series || Array.isArray(D.revenue))) new Chart(el('revenueChart'), {
    type: 'line',
    data: { labels: D.months, datasets: [{ label: 'Revenue', data: D.revenue_series || D.revenue, borderColor: C.gold, backgroundColor: fade('201,162,77'), fill: true, tension: .4, borderWidth: 2.5, pointBackgroundColor: '#fff', pointBorderColor: C.gold, pointBorderWidth: 2, pointRadius: 3, pointHoverRadius: 6 }] },
    options: { ...base, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ' ' + money(c.parsed.y) } } }, scales: { y: { ticks: { callback: money }, grid: { color: T.grid }, border: { display: false } }, x: { grid: { display: false }, border: { display: false } } } }
  });

  if (el('bookingsChart')) new Chart(el('bookingsChart'), {
    type: 'bar',
    data: { labels: D.months, datasets: [{ label: 'Bookings', data: D.bookings, backgroundColor: C.navy, borderRadius: 6 }] },
    options: { ...base, plugins: { legend: { display: false } }, scales: { y: { grid: { color: T.grid } }, x: { grid: { display: false } } } }
  });

  if (el('statusChart') && D.bookings && D.bookings.status) new Chart(el('statusChart'), {
    type: 'doughnut',
    data: { labels: Object.keys(D.bookings.status), datasets: [{ data: Object.values(D.bookings.status), backgroundColor: [C.gold, C.green, C.red, C.navy], borderWidth: 3, borderColor: T.surface, hoverOffset: 6 }] },
    options: { ...base, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
  });

  if (el('occupancyChart')) new Chart(el('occupancyChart'), {
    type: 'line',
    data: { labels: D.months, datasets: [{ label: 'Occupancy %', data: D.occupancy, borderColor: C.navy2, backgroundColor: fade('31,56,104'), fill: true, tension: .35, borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5 }] },
    options: { ...base, plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: T.grid } }, x: { grid: { display: false } } } }
  });

  if (el('roomTypeChart')) new Chart(el('roomTypeChart'), {
    type: 'pie',
    data: { labels: Object.keys(D.by_type), datasets: [{ data: Object.values(D.by_type), backgroundColor: [C.navy, C.gold, C.blue, C.green, C.goldL], borderWidth: 0 }] },
    options: { ...base, plugins: { legend: { position: 'bottom' } } }
  });

  if (el('methodChart')) new Chart(el('methodChart'), {
    type: 'doughnut',
    data: { labels: Object.keys(D.methods), datasets: [{ data: Object.values(D.methods), backgroundColor: [C.gold, C.navy, C.blue], borderWidth: 0 }] },
    options: { ...base, cutout: '60%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: (c) => ' ' + c.label + ': ' + c.parsed + '%' } } } }
  });

  jQuery(document).on('hms:theme', function () {
    T = palette(); Chart.defaults.color = T.text; Chart.defaults.borderColor = T.grid;
    Object.values(Chart.instances).forEach(function (ch) {
      const o = ch.options;
      Object.values(o.scales || {}).forEach(function (sc) { if (sc.grid && sc.grid.display !== false) sc.grid.color = T.grid; sc.ticks = sc.ticks || {}; sc.ticks.color = T.text; });
      if (o.plugins && o.plugins.legend && o.plugins.legend.labels) o.plugins.legend.labels.color = T.text;
      o.plugins = o.plugins || {}; o.plugins.tooltip = Object.assign(o.plugins.tooltip || {}, { backgroundColor: T.tip });
      if (ch.config.type === 'doughnut' || ch.config.type === 'pie') ch.data.datasets.forEach(function (d) { d.borderColor = T.surface; });
      ch.update();
    });
  });
  }
})();
