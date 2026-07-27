/**
 * TaskNova — Goals interactions. Add / delete goals via api/goals.php;
 * re-renders the list (with fresh live progress) after each change.
 */
(function () {
  'use strict';
  const list = document.getElementById('goalsList');
  const form = document.getElementById('goalForm');
  const toggle = document.getElementById('goalAddToggle');
  const cancel = document.getElementById('goalCancel');
  if (!list || !form) return;

  function api(action, data) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('csrf_token', CSRF_TOKEN);
    Object.entries(data || {}).forEach(([k, v]) => fd.append(k, v));
    return fetch(`${APP_URL}/api/goals.php`, { method: 'POST', body: fd }).then(r => r.json());
  }
  function esc(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

  function goalHTML(g) {
    const period = g.period === 'all' ? 'all time' : 'this ' + g.period;
    return `<div class="goal-card${g.done ? ' is-done' : ''}" data-id="${g.goal_id}">
      <div class="goal-head">
        <span class="goal-title">${g.done ? '<i class="bi bi-check-circle-fill"></i> ' : ''}${esc(g.title)}</span>
        <button type="button" class="goal-del" aria-label="Delete goal"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="goal-bar"><div class="goal-bar-fill" style="width:${g.pct}%"></div></div>
      <div class="goal-meta"><span><strong>${g.current}</strong> / ${g.target}</span>
        <span class="goal-period">${esc(period)}</span></div>
    </div>`;
  }
  function render(goals) {
    if (!goals.length) {
      list.classList.add('is-empty');
      list.innerHTML = `<div class="empty-state"><i class="bi bi-flag"></i>
        <div class="empty-state-title">No goals yet</div>
        <div class="empty-state-sub">Add a goal to start tracking progress.</div></div>`;
      return;
    }
    list.classList.remove('is-empty');
    list.innerHTML = goals.map(goalHTML).join('');
  }

  toggle?.addEventListener('click', () => {
    form.classList.toggle('d-none');
    if (!form.classList.contains('d-none')) document.getElementById('goalTitle').focus();
  });
  cancel?.addEventListener('click', () => { form.classList.add('d-none'); form.reset(); });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    try {
      const data = await api('create', {
        title: document.getElementById('goalTitle').value.trim(),
        metric: document.getElementById('goalMetric').value,
        target: document.getElementById('goalTarget').value,
        period: document.getElementById('goalPeriod').value,
      });
      if (data.success) {
        render(data.goals);
        form.reset(); form.classList.add('d-none');
        showToast('Goal added.', 'success');
      } else { showToast(data.message || 'Could not add goal.', 'danger'); }
    } catch (err) { showToast('Network error.', 'danger'); }
    btn.disabled = false;
  });

  list.addEventListener('click', async (e) => {
    const del = e.target.closest('.goal-del');
    if (!del) return;
    const card = del.closest('.goal-card');
    const id = card?.dataset.id;
    if (!id || !confirm('Delete this goal?')) return;
    try {
      const data = await api('delete', { goal_id: id });
      if (data.success) { render(data.goals); showToast('Goal removed.', 'success'); }
      else { showToast('Could not delete.', 'danger'); }
    } catch (err) { showToast('Network error.', 'danger'); }
  });
})();
