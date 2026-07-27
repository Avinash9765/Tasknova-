/**
 * TaskNova — Admin analytics charts (Chart.js)
 * Reads data from window.ANALYTICS (embedded server-side).
 */
(function () {
  'use strict';
  const A = window.ANALYTICS;
  if (!A || typeof Chart === 'undefined') return;

  // ---- theme-aware defaults ----
  const dark = A.theme === 'dark' || A.theme === 'bright' ? A.theme === 'dark' : false;
  const isDark = A.theme === 'dark';
  const text = isDark ? '#9AA6BD' : '#5A6377';
  const grid = isDark ? 'rgba(255,255,255,.07)' : 'rgba(15,23,42,.07)';
  Chart.defaults.color = text;
  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
  Chart.defaults.font.size = 12;

  // ---- brand palette ----
  const C = {
    indigo: '#4F46E5', violet: '#7C3AED', teal: '#14B8A6',
    amber: '#F59E0B', rose: '#F43F5E', sky: '#0EA5E9', slate: '#64748B',
  };
  const softGrid = { color: grid, drawBorder: false };

  function gradient(ctx, hex) {
    const g = ctx.createLinearGradient(0, 0, 0, 240);
    g.addColorStop(0, hex + '55');
    g.addColorStop(1, hex + '05');
    return g;
  }

  // ============ 1. PIE / DOUGHNUT — Tasks by status ============
  const pie = document.getElementById('statusPie');
  if (pie) {
    new Chart(pie, {
      type: 'doughnut',
      data: {
        labels: A.status.labels,
        datasets: [{
          data: A.status.data,
          backgroundColor: [C.slate, C.sky, C.amber, C.teal],
          borderColor: isDark ? '#131C31' : '#fff',
          borderWidth: 3, hoverOffset: 6,
        }],
      },
      options: {
        cutout: '62%', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } } },
      },
    });
  }

  // ============ 2. BAR — Tasks by priority ============
  const bar = document.getElementById('priorityBar');
  if (bar) {
    new Chart(bar, {
      type: 'bar',
      data: {
        labels: A.priority.labels,
        datasets: [{
          label: 'Tasks',
          data: A.priority.data,
          backgroundColor: [C.sky, C.amber, C.rose, '#BE123C'],
          borderRadius: 8, borderSkipped: false, maxBarThickness: 46,
        }],
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, grid: softGrid, ticks: { precision: 0 } },
        },
      },
    });
  }

  // ============ 3. LINE — Monthly growth (users vs tasks) ============
  const line = document.getElementById('growthLine');
  if (line) {
    const ctx = line.getContext('2d');
    new Chart(line, {
      type: 'line',
      data: {
        labels: A.months,
        datasets: [
          {
            label: 'New users', data: A.growthUsers,
            borderColor: C.indigo, backgroundColor: gradient(ctx, C.indigo),
            fill: true, tension: 0.4, borderWidth: 2.5,
            pointBackgroundColor: C.indigo, pointRadius: 3, pointHoverRadius: 5,
          },
          {
            label: 'New tasks', data: A.growthTasks,
            borderColor: C.teal, backgroundColor: gradient(ctx, C.teal),
            fill: true, tension: 0.4, borderWidth: 2.5,
            pointBackgroundColor: C.teal, pointRadius: 3, pointHoverRadius: 5,
          },
        ],
      },
      options: {
        responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' },
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: softGrid } },
      },
    });
  }

  // ============ 4. AREA — Revenue (demo) ============
  const rev = document.getElementById('revenueArea');
  if (rev) {
    const ctx = rev.getContext('2d');
    new Chart(rev, {
      type: 'line',
      data: {
        labels: A.months,
        datasets: [{
          label: 'Revenue (demo)', data: A.revenue,
          borderColor: C.violet, backgroundColor: gradient(ctx, C.violet),
          fill: true, tension: 0.4, borderWidth: 2.5,
          pointBackgroundColor: C.violet, pointRadius: 3, pointHoverRadius: 5,
        }],
      },
      options: {
        responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' },
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: (c) => '$' + c.parsed.y.toLocaleString() } },
        },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, grid: softGrid, ticks: { callback: (v) => '$' + (v / 1000) + 'k' } },
        },
      },
    });
  }
})();
