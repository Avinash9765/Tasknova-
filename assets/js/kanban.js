/**
 * TaskNova — Kanban board drag-and-drop.
 * Moves a card between columns and persists the new status via AJAX.
 * Optimistic UI: the card moves immediately; reverts on failure.
 */
(function () {
  'use strict';
  const board = document.getElementById('kanban');
  if (!board) return;

  let dragged = null;
  let sourceBody = null;

  function updateCounts() {
    board.querySelectorAll('.kanban-col').forEach(col => {
      const body = col.querySelector('.kanban-col-body');
      const n = body.querySelectorAll('.kanban-card').length;
      col.querySelector('.kanban-count').textContent = n;
      body.classList.toggle('is-empty', n === 0);
    });
  }

  // ---- card drag lifecycle ----
  board.addEventListener('dragstart', (e) => {
    const card = e.target.closest('.kanban-card');
    if (!card) return;
    dragged = card;
    sourceBody = card.parentElement;
    card.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', card.dataset.taskId);
  });

  board.addEventListener('dragend', () => {
    dragged?.classList.remove('dragging');
    board.querySelectorAll('.kanban-col-body.drop-target').forEach(b => b.classList.remove('drop-target'));
    dragged = null; sourceBody = null;
  });

  // ---- column drop zones ----
  board.querySelectorAll('.kanban-col-body').forEach(body => {
    body.addEventListener('dragover', (e) => {
      e.preventDefault();
      e.dataTransfer.dropEffect = 'move';
      body.classList.add('drop-target');
    });
    body.addEventListener('dragleave', (e) => {
      if (!body.contains(e.relatedTarget)) body.classList.remove('drop-target');
    });
    body.addEventListener('drop', (e) => {
      e.preventDefault();
      body.classList.remove('drop-target');
      if (!dragged || body === sourceBody) return;

      const card = dragged;
      const newStatus = body.dataset.status;
      const prevBody = sourceBody;

      // optimistic move — insert before the "empty" placeholder
      body.insertBefore(card, body.querySelector('.kanban-empty'));
      updateCounts();
      persist(card.dataset.taskId, newStatus, card, prevBody);
    });
  });

  // ---- AJAX persist ----
  async function persist(taskId, status, card, prevBody) {
    const fd = new FormData();
    fd.append('action', 'set_status');
    fd.append('task_id', taskId);
    fd.append('status', status);
    fd.append('csrf_token', CSRF_TOKEN);
    try {
      const res = await fetch(`${APP_URL}/api/task_crud.php`, { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Failed');
      showToast(data.message || 'Task moved.', 'success');
    } catch (err) {
      // revert
      prevBody.insertBefore(card, prevBody.querySelector('.kanban-empty'));
      updateCounts();
      showToast('Could not move task. Reverted.', 'danger');
    }
  }

  updateCounts();
})();
