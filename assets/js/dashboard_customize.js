/**
 * TaskNova — Dashboard customization.
 * Edit mode: drag to reorder widgets, hide/show them via the eye button
 * and a hidden-widgets tray. Layout persists per-user in a cookie
 * (tasknova_dash = {order:[...], hidden:[...]}), read back server-side.
 */
(function () {
  'use strict';
  const grid    = document.getElementById('dashGrid');
  const btn     = document.getElementById('dashCustomizeBtn');
  const label   = document.getElementById('dashCustomizeLabel');
  const resetBtn = document.getElementById('dashResetBtn');
  const tray    = document.getElementById('dashTray');
  const trayItems = document.getElementById('dashTrayItems');
  const trayEmpty = document.getElementById('dashTrayEmpty');
  if (!grid || !btn) return;

  const COOKIE = 'tasknova_dash';
  const widgets = () => Array.from(grid.querySelectorAll('.dash-widget'));
  const setCookie = (v) => { document.cookie = `${COOKIE}=${encodeURIComponent(v)};path=/;max-age=31536000;samesite=Lax`; };

  /* ---------- persistence ---------- */
  function save() {
    const order = widgets().map(w => w.dataset.widget);
    const hidden = widgets().filter(w => w.classList.contains('dash-hidden')).map(w => w.dataset.widget);
    setCookie(JSON.stringify({ order, hidden }));
  }

  /* ---------- hidden-widgets tray ---------- */
  function rebuildTray() {
    trayItems.innerHTML = '';
    const hidden = widgets().filter(w => w.classList.contains('dash-hidden'));
    hidden.forEach(w => {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'dash-tray-chip';
      chip.innerHTML = `<i class="bi bi-plus-lg"></i> ${w.dataset.title || w.dataset.widget}`;
      chip.addEventListener('click', () => showWidget(w));
      trayItems.appendChild(chip);
    });
    trayEmpty.classList.toggle('d-none', hidden.length > 0);
  }

  function hideWidget(w) {
    w.classList.add('dash-hidden');
    rebuildTray();
    save();
  }
  function showWidget(w) {
    w.classList.remove('dash-hidden');
    rebuildTray();
    save();
    // charts sized while display:none render at 0 — nudge them back
    resizeCharts();
  }
  function resizeCharts() {
    if (!window.dashCharts) return;
    requestAnimationFrame(() => {
      Object.values(window.dashCharts).forEach(c => { try { c.resize(); } catch (e) {} });
    });
  }

  // wire the eye buttons
  grid.querySelectorAll('.dash-w-hide').forEach(b => {
    b.addEventListener('click', () => hideWidget(b.closest('.dash-widget')));
  });

  /* ---------- drag to reorder ---------- */
  let dragging = null;
  function onDragStart(e) {
    const w = e.target.closest('.dash-widget');
    if (!w || !grid.classList.contains('dash-editing')) return;
    dragging = w;
    w.classList.add('dash-dragging');
    e.dataTransfer.effectAllowed = 'move';
    try { e.dataTransfer.setData('text/plain', w.dataset.widget); } catch (err) {}
  }
  function onDragEnd() {
    if (dragging) dragging.classList.remove('dash-dragging');
    dragging = null;
    save();
  }
  function afterElement(y, x) {
    const els = widgets().filter(w => w !== dragging && !w.classList.contains('dash-hidden'));
    let best = null, bestDist = Infinity;
    els.forEach(el => {
      const r = el.getBoundingClientRect();
      // insert before the closest element whose center is past the pointer
      const cy = r.top + r.height / 2, cx = r.left + r.width / 2;
      const dist = (y < cy) || (Math.abs(y - cy) < r.height / 2 && x < cx) ? (cy - y) : Infinity;
      if (dist >= 0 && dist < bestDist) { bestDist = dist; best = el; }
    });
    return best;
  }
  grid.addEventListener('dragover', (e) => {
    if (!dragging) return;
    e.preventDefault();
    const ref = afterElement(e.clientY, e.clientX);
    if (ref == null) grid.appendChild(dragging);
    else grid.insertBefore(dragging, ref);
  });
  grid.addEventListener('dragstart', onDragStart);
  grid.addEventListener('dragend', onDragEnd);

  /* ---------- edit-mode toggle ---------- */
  function setEditing(on) {
    grid.classList.toggle('dash-editing', on);
    tray.classList.toggle('d-none', !on);
    resetBtn.classList.toggle('d-none', !on);
    label.textContent = on ? 'Done' : 'Customize';
    btn.classList.toggle('btn-primary', on);
    btn.classList.toggle('btn-outline-secondary', !on);
    widgets().forEach(w => { w.draggable = on; });
    if (on) rebuildTray();
  }
  btn.addEventListener('click', () => setEditing(!grid.classList.contains('dash-editing')));

  resetBtn.addEventListener('click', () => {
    setCookie('');
    document.cookie = `${COOKIE}=;path=/;max-age=0`;
    window.location.reload();
  });
})();
