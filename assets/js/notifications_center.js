/**
 * TaskNova — Notifications Center interactions.
 * Mark-one (click), mark-all, clear-all — all AJAX, no reload.
 */
(function () {
  'use strict';
  const list = document.getElementById('ncList');
  const unreadEl = document.getElementById('ncUnread');
  const markAllBtn = document.getElementById('ncMarkAll');
  const clearBtn = document.getElementById('ncClear');
  if (!list) return;

  function unreadCount() { return list.querySelectorAll('.nc-item.nc-unread').length; }
  function refreshHeader() {
    const n = unreadCount();
    if (unreadEl) unreadEl.textContent = n;
    if (markAllBtn) markAllBtn.disabled = n === 0;
  }

  // Click an item -> mark read, then follow its link (if any)
  list.addEventListener('click', async (e) => {
    const item = e.target.closest('.nc-item');
    if (!item) return;
    const id = item.dataset.id;
    const link = item.dataset.link;

    if (item.classList.contains('nc-unread')) {
      item.classList.remove('nc-unread');
      refreshHeader();
      const fd = new FormData();
      fd.append('action', 'mark_one');
      fd.append('notification_id', id);
      fd.append('csrf_token', CSRF_TOKEN);
      fetch(`${APP_URL}/api/notifications.php`, { method: 'POST', body: fd }).catch(() => {});
    }
    if (link) window.location.href = link;
  });

  // Mark all read
  markAllBtn?.addEventListener('click', async () => {
    list.querySelectorAll('.nc-item.nc-unread').forEach(i => i.classList.remove('nc-unread'));
    refreshHeader();
    fetch(`${APP_URL}/api/notifications.php?action=mark_read`, { method: 'POST' }).catch(() => {});
    showToast('All notifications marked read.', 'success');
  });

  // Clear all
  clearBtn?.addEventListener('click', async () => {
    if (!confirm('Clear all notifications? This cannot be undone.')) return;
    const fd = new FormData();
    fd.append('action', 'clear');
    fd.append('csrf_token', CSRF_TOKEN);
    try {
      const res = await fetch(`${APP_URL}/api/notifications.php`, { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.success) throw new Error();
      list.innerHTML = `<div class="empty-state"><i class="bi bi-bell"></i>
        <div class="empty-state-title">You're all caught up</div>
        <div class="empty-state-sub">New notifications will show up here.</div></div>`;
      clearBtn.disabled = true;
      refreshHeader();
      showToast('Notifications cleared.', 'success');
    } catch (e) {
      showToast('Could not clear notifications.', 'danger');
    }
  });
})();
