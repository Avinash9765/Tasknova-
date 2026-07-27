/**
 * TaskNova — global JS: theme toggle, notifications, toast helper,
 * app-shell sidebar (mobile off-canvas), floating action button.
 */
const APP_URL = document.querySelector('meta[name="app-url"]')?.content || '';
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

/* ---------------- App shell: sidebar (mobile off-canvas) ---------------- */
(function initSidebar() {
  const sb = document.getElementById('tnSidebar');
  const burger = document.getElementById('tnBurger');
  const overlay = document.getElementById('tnOverlay');
  if (!sb || !burger) return;
  const open  = () => { sb.classList.add('open'); overlay?.classList.add('show'); };
  const close = () => { sb.classList.remove('open'); overlay?.classList.remove('show'); };
  burger.addEventListener('click', () => sb.classList.contains('open') ? close() : open());
  overlay?.addEventListener('click', close);
  sb.querySelectorAll('.tn-nav-link').forEach(a => a.addEventListener('click', close));
  window.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
})();

/* ---------------- Floating action button ---------------- */
(function initFab() {
  const wrap = document.getElementById('tnFabWrap');
  const fab = document.getElementById('tnFab');
  if (!wrap || !fab) return;
  fab.addEventListener('click', (e) => { e.stopPropagation(); wrap.classList.toggle('open'); });
  document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) wrap.classList.remove('open'); });
})();

/* ---------------- Theme customizer (accent + density + theme) ---------------- */
(function initCustomizer() {
  const drawer = document.getElementById('tnCustomizer');
  const toggle = document.getElementById('tnCzToggle');
  const overlay = document.getElementById('tnCzOverlay');
  const closeBtn = document.getElementById('tnCzClose');
  if (!drawer || !toggle) return;
  const root = document.documentElement;

  function setCookie(name, val) { document.cookie = `${name}=${encodeURIComponent(val)};path=/;max-age=31536000;samesite=Lax`; }
  const open = () => { drawer.classList.add('open'); overlay?.classList.add('show'); syncActive(); };
  const close = () => { drawer.classList.remove('open'); overlay?.classList.remove('show'); };
  toggle.addEventListener('click', open);
  closeBtn?.addEventListener('click', close);
  overlay?.addEventListener('click', close);
  window.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

  // reflect current selections
  function syncActive() {
    const theme = root.getAttribute('data-theme') || 'light';
    const accent = root.getAttribute('data-accent') || 'indigo';
    const density = root.getAttribute('data-density') || 'comfortable';
    drawer.querySelectorAll('[data-theme-val]').forEach(b => b.classList.toggle('active', b.dataset.themeVal === theme));
    drawer.querySelectorAll('[data-accent-val]').forEach(b => b.classList.toggle('active', b.dataset.accentVal === accent));
    drawer.querySelectorAll('[data-density-val]').forEach(b => b.classList.toggle('active', b.dataset.densityVal === density));
  }

  // Theme (persists to cookie + server for logged-in users)
  drawer.querySelectorAll('[data-theme-val]').forEach(btn => btn.addEventListener('click', () => {
    const v = btn.dataset.themeVal;
    root.setAttribute('data-theme', v);
    setCookie('tasknova_theme', v);
    localStorage.setItem('tasknova_theme', v);
    fetch(`${APP_URL}/api/update_theme.php`, {
      method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `theme=${v}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`,
    }).catch(() => {});
    syncActive();
  }));

  // Accent (cookie-persisted)
  drawer.querySelectorAll('[data-accent-val]').forEach(sw => sw.addEventListener('click', () => {
    const v = sw.dataset.accentVal;
    root.setAttribute('data-accent', v);
    setCookie('tasknova_accent', v);
    syncActive();
  }));

  // Density (cookie-persisted)
  drawer.querySelectorAll('[data-density-val]').forEach(btn => btn.addEventListener('click', () => {
    const v = btn.dataset.densityVal;
    root.setAttribute('data-density', v);
    setCookie('tasknova_density', v);
    syncActive();
  }));
})();

/* ---------------- Toast helper ---------------- */
function showToast(message, type = 'success') {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.setAttribute('role', 'status');
    container.setAttribute('aria-live', 'polite');
    container.setAttribute('aria-atomic', 'true');
    document.body.appendChild(container);
  }
  const toastEl = document.createElement('div');
  toastEl.className = `toast align-items-center text-bg-${type === 'success' ? 'success' : 'danger'} border-0`;
  toastEl.innerHTML = `<div class="d-flex">
      <div class="toast-body">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>`;
  container.appendChild(toastEl);
  const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
  toast.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}

/* ---------------- Theme (light -> dark -> bright -> light) ---------------- */
(function initTheme() {
  const THEME_ORDER = ['light', 'dark', 'bright'];
  const THEME_ICONS = { light: 'bi-sun-fill', dark: 'bi-moon-stars-fill', bright: 'bi-stars' };
  const toggles = document.querySelectorAll('#themeToggle');
  if (!toggles.length) return;

  const stored = document.documentElement.getAttribute('data-theme') || 'light';
  updateIcons(stored);

  toggles.forEach(toggle => toggle.addEventListener('click', () => {
    const current = document.documentElement.getAttribute('data-theme') || 'light';
    const next = THEME_ORDER[(THEME_ORDER.indexOf(current) + 1) % THEME_ORDER.length];
    document.documentElement.setAttribute('data-theme', next);
    updateIcons(next);
    localStorage.setItem('tasknova_theme', next);
    fetch(`${APP_URL}/api/update_theme.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `theme=${next}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`,
    });
  }));

  function updateIcons(theme) {
    toggles.forEach(toggle => {
      const icon = toggle.querySelector('i');
      if (icon) icon.className = `bi ${THEME_ICONS[theme] || THEME_ICONS.light}`;
    });
  }
})();

/* ---------------- Language switcher ---------------- */
(function initLanguage() {
  document.querySelectorAll('.lang-option').forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const lang = link.dataset.lang;
      fetch(`${APP_URL}/api/update_locale.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `locale=${encodeURIComponent(lang)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`,
      }).finally(() => window.location.reload());
    });
  });
})();

/* ---------------- Notifications dropdown ---------------- */
(function initNotifications() {
  const list = document.getElementById('notifList');
  const badge = document.getElementById('notifBadge');
  if (!list) return;

  async function loadNotifications() {
    try {
      const res = await fetch(`${APP_URL}/api/notifications.php?action=list`);
      const data = await res.json();
      if (!data.success) return;

      if (data.unread_count > 0) {
        badge.textContent = data.unread_count;
        badge.classList.remove('d-none');
      } else {
        badge.classList.add('d-none');
      }

      if (!data.notifications.length) {
        list.innerHTML = '<div class="text-center text-muted py-3">You\'re all caught up 🎉</div>';
        return;
      }

      list.innerHTML = data.notifications.map(n => `
        <div class="dropdown-item-text py-2 border-bottom">
          <div class="fw-semibold small">${escapeHtml(n.title)}</div>
          <div class="text-muted small">${escapeHtml(n.message)}</div>
        </div>`).join('');
    } catch (e) { /* fail silently, non-critical UI */ }
  }

  document.querySelector('[data-bs-toggle="dropdown"] .bi-bell-fill')?.closest('button')
    .addEventListener('click', () => {
      fetch(`${APP_URL}/api/notifications.php?action=mark_read`, { method: 'POST' });
      badge?.classList.add('d-none');
    });

  loadNotifications();
  setInterval(loadNotifications, 20000);
})();

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}
