/**
 * TaskNova — Team management interactions (add / remove members).
 */
(function () {
  'use strict';
  const board = document.querySelector('.app-shell');
  if (!board || !document.querySelector('.team-card')) return;

  function api(data) {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    return fetch(`${APP_URL}/api/team.php`, { method: 'POST', body: fd }).then(r => r.json());
  }
  function esc(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

  function bumpCount(card, delta) {
    const el = card.querySelector('.tc-num');
    if (el) el.textContent = Math.max(1, (parseInt(el.textContent) || 1) + delta);
  }

  document.addEventListener('click', async (e) => {
    // Add member
    const addBtn = e.target.closest('.team-add-btn');
    if (addBtn) {
      const card = addBtn.closest('.team-card');
      const select = card.querySelector('.team-add-select');
      const uid = select.value;
      if (!uid) { showToast('Pick a user to add.', 'danger'); return; }
      const name = select.options[select.selectedIndex].text;
      addBtn.disabled = true;
      try {
        const data = await api({ action: 'add_member', project_id: card.dataset.project, user_id: uid });
        if (data.success) {
          const m = data.member;
          const row = document.createElement('div');
          row.className = 'team-member team-member-new';
          row.dataset.user = m.user_id;
          row.innerHTML = `<img src="${APP_URL}/${esc(m.avatar || 'assets/img/default-avatar.png')}" class="team-avatar" alt="">
            <div class="team-member-body">
              <div class="team-member-name">${esc(m.full_name)} <span class="team-role">Member</span></div>
              <div class="team-member-meta">0 tasks · 0 done</div>
            </div>
            <button class="team-remove" title="Remove from project" aria-label="Remove"><i class="bi bi-x-lg"></i></button>`;
          card.querySelector('.team-members').appendChild(row);
          bumpCount(card, +1);
          // remove from picker
          select.querySelector(`option[value="${uid}"]`)?.remove();
          select.value = '';
          showToast(data.message, 'success');
        } else { showToast(data.message || 'Could not add.', 'danger'); }
      } catch (err) { showToast('Network error.', 'danger'); }
      addBtn.disabled = false;
      return;
    }

    // Remove member
    const rm = e.target.closest('.team-remove');
    if (rm) {
      const card = rm.closest('.team-card');
      const row = rm.closest('.team-member');
      const uid = row.dataset.user;
      const name = row.querySelector('.team-member-name')?.textContent.trim() || 'this member';
      if (!confirm(`Remove ${name} from the project?`)) return;
      try {
        const data = await api({ action: 'remove_member', project_id: card.dataset.project, user_id: uid });
        if (data.success) {
          const select = card.querySelector('.team-add-select');
          if (select) {
            const opt = document.createElement('option');
            opt.value = uid; opt.textContent = row.querySelector('.team-member-name').childNodes[0].textContent.trim();
            select.appendChild(opt);
          }
          row.style.transition = 'opacity .18s, transform .18s';
          row.style.opacity = '0'; row.style.transform = 'translateX(8px)';
          setTimeout(() => row.remove(), 180);
          bumpCount(card, -1);
          showToast(data.message, 'success');
        } else { showToast(data.message || 'Could not remove.', 'danger'); }
      } catch (err) { showToast('Network error.', 'danger'); }
    }
  });
})();
