/**
 * TaskNova — Sticky Notes interactions.
 * Add, autosave (debounced), recolor, and delete notes via api/notes.php.
 * New notes are created on first keystroke so empty notes aren't persisted.
 */
(function () {
  'use strict';
  const board = document.getElementById('notesBoard');
  const addBtn = document.getElementById('noteAddBtn');
  const empty = document.getElementById('notesEmpty');
  const tpl = document.getElementById('noteTemplate');
  if (!board || !tpl) return;

  const COLORS = ['yellow', 'green', 'blue', 'pink', 'purple', 'orange'];
  const timers = new WeakMap();

  function api(action, data) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('csrf_token', CSRF_TOKEN);
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    return fetch(`${APP_URL}/api/notes.php`, { method: 'POST', body: fd }).then(r => r.json());
  }

  function colorOf(note) {
    const c = COLORS.find(x => note.classList.contains('note-' + x));
    return c || 'yellow';
  }
  function refreshEmpty() {
    const has = board.querySelector('.note');
    empty?.classList.toggle('d-none', !!has);
  }
  function flashSaved(note) {
    const el = note.querySelector('.note-saved');
    if (!el) return;
    el.textContent = 'Saved';
    el.classList.add('show');
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove('show'), 1200);
  }

  async function save(note, immediate) {
    const run = async () => {
      const body = note.querySelector('.note-body').value;
      const res = await api('save', { note_id: note.dataset.id || 0, body, color: colorOf(note) });
      if (res.success) {
        if (res.note_id && !note.dataset.id) note.dataset.id = res.note_id;
        flashSaved(note);
        const time = note.querySelector('.note-time');
        if (time) time.textContent = 'edited just now';
      }
    };
    clearTimeout(timers.get(note));
    if (immediate) return run();
    timers.set(note, setTimeout(run, 600));
  }

  function wire(note) {
    note.querySelector('.note-body').addEventListener('input', () => save(note));
    note.querySelectorAll('.note-swatch').forEach(sw => sw.addEventListener('click', () => {
      const c = sw.dataset.color;
      COLORS.forEach(x => note.classList.remove('note-' + x));
      note.classList.add('note-' + c);
      note.querySelectorAll('.note-swatch').forEach(s => s.classList.toggle('active', s === sw));
      save(note, true);
    }));
    note.querySelector('.note-del').addEventListener('click', async () => {
      const id = note.dataset.id;
      const hasText = note.querySelector('.note-body').value.trim() !== '';
      if (id && hasText && !confirm('Delete this note?')) return;
      if (id) await api('delete', { note_id: id });
      note.style.transition = 'opacity .18s, transform .18s';
      note.style.opacity = '0';
      note.style.transform = 'scale(.92)';
      setTimeout(() => { note.remove(); refreshEmpty(); }, 180);
    });
  }

  // wire existing notes
  board.querySelectorAll('.note').forEach(wire);

  addBtn?.addEventListener('click', () => {
    const node = tpl.content.firstElementChild.cloneNode(true);
    board.prepend(node);
    wire(node);
    refreshEmpty();
    node.querySelector('.note-body').focus();
  });
})();
