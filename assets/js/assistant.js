/**
 * TaskNova — AI Assistant panel.
 * Slide-out chat that queries /api/assistant.php (rule-based, data-backed)
 * and renders replies + linked task/project cards. No page reloads.
 */
(function () {
  'use strict';
  const panel   = document.getElementById('tnAi');
  const toggle  = document.getElementById('tnAiToggle');
  const overlay = document.getElementById('tnAiOverlay');
  const closeBtn = document.getElementById('tnAiClose');
  const log     = document.getElementById('tnAiLog');
  const form    = document.getElementById('tnAiForm');
  const input   = document.getElementById('tnAiText');
  const sugWrap = document.getElementById('tnAiSuggests');
  if (!panel || !toggle) return;

  let greeted = false;

  const open = () => {
    panel.classList.add('open');
    overlay?.classList.add('show');
    if (!greeted) { greeted = true; send('help', true); }
    setTimeout(() => input?.focus(), 250);
  };
  const close = () => { panel.classList.remove('open'); overlay?.classList.remove('show'); };

  toggle.addEventListener('click', () => panel.classList.contains('open') ? close() : open());
  closeBtn?.addEventListener('click', close);
  overlay?.addEventListener('click', close);
  window.addEventListener('keydown', e => { if (e.key === 'Escape' && panel.classList.contains('open')) close(); });

  function esc(str) { const d = document.createElement('div'); d.textContent = str == null ? '' : String(str); return d.innerHTML; }

  function addBubble(role, htmlOrText, isHtml) {
    const b = document.createElement('div');
    b.className = `tn-ai-msg ${role}`;
    b.innerHTML = isHtml ? htmlOrText : esc(htmlOrText).replace(/\n/g, '<br>');
    log.appendChild(b);
    log.scrollTop = log.scrollHeight;
    return b;
  }

  function typingBubble() {
    const b = document.createElement('div');
    b.className = 'tn-ai-msg bot tn-ai-typing';
    b.innerHTML = '<span></span><span></span><span></span>';
    log.appendChild(b);
    log.scrollTop = log.scrollHeight;
    return b;
  }

  function renderItems(items) {
    if (!items || !items.length) return '';
    const rows = items.map(it => {
      const due = it.due ? `<span class="tn-ai-card-due">${esc(fmtDue(it.due))}</span>` : '';
      const dot = it.priority ? `<span class="tn-ai-dot p-${esc(it.priority)}"></span>` : '';
      const href = it.link ? `${APP_URL}${it.link}` : '#';
      return `<a class="tn-ai-card" href="${href}">
        ${dot}<span class="tn-ai-card-body"><span class="tn-ai-card-title">${esc(it.title)}</span>
        <span class="tn-ai-card-meta">${esc(it.meta || '')}</span></span>${due}</a>`;
    }).join('');
    return `<div class="tn-ai-cards">${rows}</div>`;
  }

  function fmtDue(d) {
    const today = new Date(); today.setHours(0, 0, 0, 0);
    const due = new Date(d + 'T00:00:00');
    const days = Math.round((due - today) / 86400000);
    if (days < 0) return `${Math.abs(days)}d overdue`;
    if (days === 0) return 'Today';
    if (days === 1) return 'Tomorrow';
    if (days <= 7) return `${days}d`;
    return due.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
  }

  function renderSuggests(list) {
    sugWrap.innerHTML = '';
    (list || []).forEach(text => {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'tn-ai-chip';
      chip.textContent = text;
      chip.addEventListener('click', () => send(text));
      sugWrap.appendChild(chip);
    });
  }

  async function send(message, silent) {
    if (!silent) addBubble('user', message);
    input.value = '';
    sugWrap.innerHTML = '';
    const typing = typingBubble();

    try {
      const fd = new FormData();
      fd.append('message', message);
      fd.append('csrf_token', CSRF_TOKEN);
      const res = await fetch(`${APP_URL}/api/assistant.php`, { method: 'POST', body: fd });
      const data = await res.json();
      typing.remove();
      if (!data.success) throw new Error();
      const body = esc(data.reply).replace(/\n/g, '<br>') + renderItems(data.items);
      addBubble('bot', body, true);
      renderSuggests(data.suggestions);
    } catch (e) {
      typing.remove();
      addBubble('bot', "Sorry — I couldn't reach your workspace just now. Please try again.");
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (text) send(text);
  });
})();
