/**
 * TaskNova — Security Center actions (revoke sessions).
 */
(function () {
  'use strict';
  const list = document.getElementById('secSessionList');
  const revokeAll = document.getElementById('secRevokeAll');
  if (!list) return;

  async function post(body) {
    body.append('csrf_token', CSRF_TOKEN);
    const res = await fetch(`${APP_URL}/api/security.php`, { method: 'POST', body });
    return res.json();
  }

  list.addEventListener('click', async (e) => {
    const btn = e.target.closest('.sec-revoke');
    if (!btn) return;
    const row = btn.closest('.sec-session');
    const sid = row?.dataset.sid;
    if (!sid || !confirm('Revoke this session? That device will be signed out.')) return;
    btn.disabled = true;
    const fd = new FormData();
    fd.append('action', 'revoke_session');
    fd.append('session_id', sid);
    try {
      const data = await post(fd);
      if (data.success) {
        row.style.transition = 'opacity .2s, transform .2s';
        row.style.opacity = '0';
        row.style.transform = 'translateX(8px)';
        setTimeout(() => row.remove(), 200);
        showToast(data.message, 'success');
      } else { btn.disabled = false; showToast(data.message || 'Could not revoke.', 'danger'); }
    } catch (err) { btn.disabled = false; showToast('Network error.', 'danger'); }
  });

  revokeAll?.addEventListener('click', async () => {
    if (!confirm('Sign out all other sessions? Only this device will stay signed in.')) return;
    revokeAll.disabled = true;
    const fd = new FormData();
    fd.append('action', 'revoke_others');
    try {
      const data = await post(fd);
      showToast(data.message, data.success ? 'success' : 'danger');
      if (data.success && data.revoked > 0) {
        list.querySelectorAll('.sec-session:not(.is-current)').forEach(el => el.remove());
        revokeAll.remove();
      } else { revokeAll.disabled = false; }
    } catch (err) { revokeAll.disabled = false; showToast('Network error.', 'danger'); }
  });
})();
