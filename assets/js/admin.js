/**
 * TaskNova — Admin panel: role management + status toggling
 */
document.querySelectorAll('.role-select').forEach(select => {
  select.addEventListener('change', async () => {
    const formData = new FormData();
    formData.append('action', 'update_role');
    formData.append('user_id', select.dataset.userId);
    formData.append('role', select.value);
    formData.append('csrf_token', CSRF_TOKEN);

    const res = await fetch(`${APP_URL}/api/admin_users.php`, { method: 'POST', body: formData });
    const data = await res.json();
    showToast(data.message || (data.success ? 'Updated.' : 'Failed.'), data.success ? 'success' : 'danger');
  });
});

document.querySelectorAll('.toggle-status-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    if (!confirm('Are you sure you want to change this user\'s access status?')) return;
    const formData = new FormData();
    formData.append('action', 'toggle_status');
    formData.append('user_id', btn.dataset.userId);
    formData.append('csrf_token', CSRF_TOKEN);

    const res = await fetch(`${APP_URL}/api/admin_users.php`, { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) {
      showToast('User status updated.', 'success');
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.message || 'Failed to update status.', 'danger');
    }
  });
});
