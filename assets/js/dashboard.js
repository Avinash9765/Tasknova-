/**
 * TaskNova — Dashboard charts (Chart.js)
 */
document.addEventListener('DOMContentLoaded', async () => {
  const styles = getComputedStyle(document.documentElement);
  const indigo = styles.getPropertyValue('--indigo').trim();
  const teal = styles.getPropertyValue('--teal').trim();
  const amber = styles.getPropertyValue('--amber').trim();
  const rose = styles.getPropertyValue('--rose').trim();
  const textMuted = styles.getPropertyValue('--text-muted').trim();

  window.dashCharts = window.dashCharts || {};

  // Status breakdown (doughnut)
  const statusEl = document.getElementById('statusChart');
  if (!statusEl) return;
  const statusRes = await fetch(`${APP_URL}/api/chart_data.php?type=status`);
  const statusData = await statusRes.json();

  window.dashCharts.statusChart = new Chart(statusEl, {
    type: 'doughnut',
    data: {
      labels: statusData.labels,
      datasets: [{
        data: statusData.data,
        backgroundColor: [ '#94A3B8', indigo, amber, teal ],
        borderWidth: 0,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { color: textMuted, usePointStyle: true, padding: 14 } } },
      cutout: '68%',
    },
  });

  // Trend (line)
  const trendRes = await fetch(`${APP_URL}/api/chart_data.php?type=trend`);
  const trendData = await trendRes.json();

  window.dashCharts.trendChart = new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
      labels: trendData.labels,
      datasets: [{
        label: 'Tasks completed',
        data: trendData.data,
        borderColor: teal,
        backgroundColor: 'rgba(20,184,166,0.12)',
        fill: true,
        tension: 0.35,
        pointBackgroundColor: teal,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { ticks: { color: textMuted }, grid: { display: false } },
        y: { ticks: { color: textMuted, precision: 0 }, grid: { color: 'rgba(148,163,184,.15)' } },
      },
    },
  });
});
