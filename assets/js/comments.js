/**
 * TaskNova — Task comments thread (load + post via AJAX).
 */
(function () {
  'use strict';
  const thread = document.getElementById('commentThread');
  const form = document.getElementById('commentForm');
  const input = document.getElementById('commentBody');
  const taskId = window.TASK_ID;
  if (!thread || !form || !taskId) return;

  async function load() {
    try {
      const res = await fetch(`${APP_URL}/api/comments.php?action=list&task_id=${taskId}`);
      const data = await res.json();
      if (!data.success) { thread.innerHTML = `<div class="text-muted small py-3">${data.message || 'Could not load comments.'}</div>`; return; }
      render(data.comments);
    } catch (e) {
      thread.innerHTML = `<div class="text-danger small py-3">Failed to load comments.</div>`;
    }
  }

  function render(comments) {
    if (!comments.length) {
      thread.innerHTML = `<div class="empty-state py-4"><i class="bi bi-chat-dots"></i>
        <div class="empty-state-title">No comments yet</div>
        <div class="empty-state-sub">Start the conversation below.</div></div>`;
      return;
    }
    thread.innerHTML = comments.map(commentHtml).join('');
    thread.scrollTop = thread.scrollHeight;
  }

  function commentHtml(c) {
    const initials = (c.full_name || '?').trim().split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase();
    return `<div class="comment ${c.is_me ? 'comment-me' : ''}">
      <div class="comment-av">${escapeHtml(initials)}</div>
      <div class="comment-bubble">
        <div class="comment-head"><strong>${escapeHtml(c.full_name)}</strong><span class="comment-time">${timeAgo(c.created_at)}</span></div>
        <div class="comment-body">${escapeHtml(c.body)}</div>
      </div>
    </div>`;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = input.value.trim();
    if (!body) return;
    const btn = form.querySelector('button');
    btn.disabled = true;

    const fd = new FormData();
    fd.append('action', 'add');
    fd.append('task_id', taskId);
    fd.append('body', body);
    fd.append('csrf_token', CSRF_TOKEN);

    try {
      const res = await fetch(`${APP_URL}/api/comments.php`, { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.success) { showToast(data.message || 'Failed.', 'danger'); return; }
      // append the new comment; clear the empty state if present
      if (thread.querySelector('.empty-state')) thread.innerHTML = '';
      thread.insertAdjacentHTML('beforeend', commentHtml(data.comment));
      thread.scrollTop = thread.scrollHeight;
      input.value = '';
    } catch (e) {
      showToast('Something went wrong.', 'danger');
    } finally {
      btn.disabled = false;
    }
  });

  function escapeHtml(str) { const d = document.createElement('div'); d.textContent = str == null ? '' : str; return d.innerHTML; }
  function timeAgo(ts) {
    const diff = (Date.now() - new Date(ts.replace(' ', 'T')).getTime()) / 1000;
    if (diff < 60) return 'just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
    return new Date(ts.replace(' ', 'T')).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
  }

  load();
})();
