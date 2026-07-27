/**
 * TaskNova — Command Palette (⌘/Ctrl+K) + global search + keyboard shortcuts.
 * A single overlay that fuzzy-matches built-in commands and, in parallel,
 * queries /api/search.php for tasks & projects. Full keyboard control.
 */
(function () {
  'use strict';
  const root     = document.getElementById('tnCmdk');
  const backdrop = document.getElementById('tnCmdkBackdrop');
  const input    = document.getElementById('tnCmdkInput');
  const results  = document.getElementById('tnCmdkResults');
  const trigger  = document.getElementById('tnSearchTrigger');
  const shortcuts = document.getElementById('tnShortcuts');
  if (!root || !input) return;

  const APP = window.APP_URL || '';
  const go = (path) => { window.location.href = `${APP}${path}`; };
  const clickEl = (id) => document.getElementById(id)?.click();

  /* ---------------- built-in commands (labels via TN_I18N) ---------------- */
  const I = window.TN_I18N || {};
  const L = (k, fb) => (I.cmd && I.cmd[k]) || fb;
  const G = (k) => (I.groups && I.groups[k]) || k;
  const NAV = G('Navigate'), CREATE = G('Create'), ACT = G('Actions');
  const COMMANDS = [
    { label: L('dashboard', 'Go to Dashboard'),     icon: 'bi-speedometer2',      group: NAV, kw: 'home dashboard overview डैशबोर्ड panel', run: () => go('/dashboard/index.php') },
    { label: L('projects', 'Go to Projects'),       icon: 'bi-kanban',            group: NAV, kw: 'projects प्रोजेक्ट proyectos projets', run: () => go('/projects/index.php') },
    { label: L('team', 'Go to Team'),               icon: 'bi-people',            group: NAV, kw: 'team members people टीम equipo équipe', run: () => go('/team/index.php') },
    { label: L('tasks', 'Go to Tasks'),             icon: 'bi-check2-square',     group: NAV, kw: 'tasks list कार्य tareas tâches', run: () => go('/tasks/index.php') },
    { label: L('board', 'Go to Board'),             icon: 'bi-columns-gap',       group: NAV, kw: 'board kanban बोर्ड tablero tableau', run: () => go('/tasks/board.php') },
    { label: L('calendar', 'Go to Calendar'),       icon: 'bi-calendar3',         group: NAV, kw: 'calendar कैलेंडर calendario calendrier', run: () => go('/calendar/index.php') },
    { label: L('timeline', 'Go to Timeline'),       icon: 'bi-bar-chart-steps',   group: NAV, kw: 'gantt timeline टाइमलाइन cronograma chronologie', run: () => go('/gantt/index.php') },
    { label: L('activity', 'Go to Activity'),       icon: 'bi-clock-history',     group: NAV, kw: 'activity log गतिविधि actividad activité', run: () => go('/activity/index.php') },
    { label: L('notifications', 'Go to Notifications'), icon: 'bi-bell',          group: NAV, kw: 'notifications alerts सूचना notificaciones', run: () => go('/notifications/index.php') },
    { label: L('reports', 'Go to Reports'),         icon: 'bi-file-earmark-bar-graph', group: NAV, kw: 'reports pdf रिपोर्ट informes rapports', run: () => go('/reports/index.php') },
    { label: L('notes', 'Go to Sticky Notes'),      icon: 'bi-sticky',            group: NAV, kw: 'notes sticky नोट्स notas', run: () => go('/notes/index.php') },
    { label: L('goals', 'Go to Goals'),             icon: 'bi-trophy',            group: NAV, kw: 'goals achievements लक्ष्य objetivos objectifs', run: () => go('/goals/index.php') },
    { label: L('security', 'Go to Security'),        icon: 'bi-shield-lock',      group: NAV, kw: 'security sessions सुरक्षा seguridad sécurité', run: () => go('/security/index.php') },
    { label: L('new_task', 'New task'),             icon: 'bi-plus-lg',           group: CREATE, kw: 'new create task add नया कार्य', run: () => go('/tasks/index.php?new=1') },
    { label: L('new_project', 'New project'),       icon: 'bi-folder-plus',       group: CREATE, kw: 'new create project add नया प्रोजेक्ट', run: () => go('/projects/index.php?new=1') },
    { label: L('focus', 'Start Focus timer'),       icon: 'bi-stopwatch',         group: ACT, kw: 'focus pomodoro timer फोकस', run: () => { close(); (window.tnFocusOpen || (() => clickEl('tnFocusOpenBtn')))(); } },
    { label: L('ai', 'Ask TaskNova AI'),            icon: 'bi-stars',             group: ACT, kw: 'ai assistant chat ask', run: () => { close(); clickEl('tnAiToggle'); } },
    { label: L('customize', 'Customize appearance'),icon: 'bi-sliders',           group: ACT, kw: 'theme customize accent density appearance', run: () => { close(); clickEl('tnCzToggle'); } },
    { label: L('toggle_theme', 'Toggle theme'),     icon: 'bi-circle-half',       group: ACT, kw: 'dark light bright theme toggle', run: () => clickEl('themeToggle') },
    { label: L('shortcuts', 'Keyboard shortcuts'),  icon: 'bi-keyboard',          group: ACT, kw: 'keyboard shortcuts help keys', run: () => { close(); openShortcuts(); } },
    { label: L('signout', 'Sign out'),              icon: 'bi-box-arrow-right',   group: ACT, kw: 'logout sign out exit', run: () => go('/auth/logout.php') },
  ];

  const statusColor = { todo: '#94A3B8', in_progress: '#6366F1', review: '#F59E0B', done: '#10B981' };
  const prioColor   = { low: '#64748b', medium: '#0ea5e9', high: '#f59e0b', urgent: '#ef4444' };

  let flat = [];        // selectable rows, parallel to DOM
  let active = -1;
  let searchTimer = null;
  let reqId = 0;

  function esc(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

  /* ---------------- open / close ---------------- */
  function open() {
    if (!root.hasAttribute('hidden')) return;
    root.removeAttribute('hidden');
    document.body.style.overflow = 'hidden';
    input.value = '';
    render('');
    requestAnimationFrame(() => { root.classList.add('show'); input.focus(); });
  }
  function close() {
    root.classList.remove('show');
    document.body.style.overflow = '';
    setTimeout(() => root.setAttribute('hidden', ''), 180);
  }
  const isOpen = () => !root.hasAttribute('hidden');

  trigger?.addEventListener('click', open);
  backdrop?.addEventListener('click', close);

  /* ---------------- rendering ---------------- */
  function matchCommands(q) {
    if (!q) return COMMANDS;
    const t = q.toLowerCase();
    return COMMANDS.filter(c => c.label.toLowerCase().includes(t) || c.kw.includes(t));
  }

  function render(q, search) {
    flat = [];
    let html = '';

    // Commands, grouped
    const cmds = matchCommands(q);
    const groups = {};
    cmds.forEach(c => { (groups[c.group] = groups[c.group] || []).push(c); });
    Object.keys(groups).forEach(g => {
      html += `<div class="tn-cmdk-group">${esc(g)}</div>`;
      groups[g].forEach(c => {
        const i = flat.length; flat.push({ run: c.run });
        html += `<div class="tn-cmdk-item" role="option" data-i="${i}">
          <i class="bi ${c.icon}"></i><span class="tn-cmdk-label">${esc(c.label)}</span></div>`;
      });
    });

    // Search results area
    if (q) {
      if (search === undefined) {
        // still loading — skeletons
        html += `<div class="tn-cmdk-group">${esc(G('Search'))}</div>`;
        for (let s = 0; s < 3; s++) html += `<div class="tn-cmdk-skel"></div>`;
      } else {
        if (search.tasks.length) {
          html += `<div class="tn-cmdk-group">${esc(G('Tasks'))}</div>`;
          search.tasks.forEach(t => {
            const i = flat.length; flat.push({ run: () => go(t.link) });
            html += `<div class="tn-cmdk-item" role="option" data-i="${i}">
              <span class="tn-cmdk-dot" style="background:${prioColor[t.priority] || '#94A3B8'}"></span>
              <span class="tn-cmdk-label">${esc(t.title)}</span>
              <span class="tn-cmdk-meta"><span class="tn-cmdk-status" style="color:${statusColor[t.status] || '#94A3B8'}">${esc(t.status.replace('_', ' '))}</span> · ${esc(t.project)}</span></div>`;
          });
        }
        if (search.projects.length) {
          html += `<div class="tn-cmdk-group">${esc(G('Projects'))}</div>`;
          search.projects.forEach(p => {
            const i = flat.length; flat.push({ run: () => go(p.link) });
            html += `<div class="tn-cmdk-item" role="option" data-i="${i}">
              <i class="bi bi-folder2"></i><span class="tn-cmdk-label">${esc(p.title)}</span>
              <span class="tn-cmdk-meta">${esc(p.status.replace('_', ' '))}</span></div>`;
          });
        }
        if (!cmds.length && !search.tasks.length && !search.projects.length) {
          html = `<div class="tn-cmdk-empty"><i class="bi bi-search"></i>
            <div>${esc(I.noResults || 'No results for')} “${esc(q)}”</div><small>${esc(I.noResultsSub || 'Try a different term or a command name.')}</small></div>`;
        }
      }
    }

    results.innerHTML = html;
    active = flat.length ? 0 : -1;
    highlight();
    bindRows();
  }

  function bindRows() {
    results.querySelectorAll('.tn-cmdk-item').forEach(row => {
      row.addEventListener('mousemove', () => { active = +row.dataset.i; highlight(); });
      row.addEventListener('click', () => run(+row.dataset.i));
    });
  }
  function highlight() {
    results.querySelectorAll('.tn-cmdk-item').forEach(row => {
      const on = +row.dataset.i === active;
      row.classList.toggle('active', on);
      if (on) { input.setAttribute('aria-activedescendant', ''); row.scrollIntoView({ block: 'nearest' }); }
    });
  }
  function run(i) { if (flat[i]) flat[i].run(); }

  /* ---------------- search (debounced) ---------------- */
  input.addEventListener('input', () => {
    const q = input.value.trim();
    render(q); // instant: commands + skeletons
    clearTimeout(searchTimer);
    if (!q) return;
    const my = ++reqId;
    searchTimer = setTimeout(async () => {
      try {
        const res = await fetch(`${APP}/api/search.php?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (my !== reqId || input.value.trim() !== q) return; // stale
        render(q, { tasks: data.tasks || [], projects: data.projects || [] });
      } catch (e) {
        if (my === reqId) render(q, { tasks: [], projects: [] });
      }
    }, 180);
  });

  /* ---------------- palette keyboard ---------------- */
  input.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (flat.length) { active = (active + 1) % flat.length; highlight(); } }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (flat.length) { active = (active - 1 + flat.length) % flat.length; highlight(); } }
    else if (e.key === 'Enter') { e.preventDefault(); if (active >= 0) run(active); }
    else if (e.key === 'Escape') { e.preventDefault(); close(); }
  });

  /* ---------------- shortcuts overlay ---------------- */
  function openShortcuts() { shortcuts?.removeAttribute('hidden'); requestAnimationFrame(() => shortcuts?.classList.add('show')); }
  function closeShortcuts() { shortcuts?.classList.remove('show'); setTimeout(() => shortcuts?.setAttribute('hidden', ''), 180); }
  document.getElementById('tnShortcutsClose')?.addEventListener('click', closeShortcuts);
  document.getElementById('tnShortcutsBackdrop')?.addEventListener('click', closeShortcuts);
  const shortcutsOpen = () => shortcuts && !shortcuts.hasAttribute('hidden');

  /* ---------------- global shortcuts ---------------- */
  const isTyping = (e) => {
    const el = e.target;
    return el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.isContentEditable || el.tagName === 'SELECT');
  };
  let gPending = false, gTimer = null;
  const GOTO = { d: '/dashboard/index.php', p: '/projects/index.php', t: '/tasks/index.php', b: '/tasks/board.php', c: '/calendar/index.php' };

  document.addEventListener('keydown', (e) => {
    // ⌘/Ctrl+K — open palette (works even while typing)
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); isOpen() ? close() : open(); return; }
    // ⌘/Ctrl+J — AI assistant
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'j') { e.preventDefault(); clickEl('tnAiToggle'); return; }

    if (e.key === 'Escape') { if (shortcutsOpen()) closeShortcuts(); return; }
    if (isTyping(e) || e.metaKey || e.ctrlKey || e.altKey) return;

    if (gPending) {
      gPending = false; clearTimeout(gTimer);
      const dest = GOTO[e.key.toLowerCase()];
      if (dest) { e.preventDefault(); go(dest); return; }
    }
    if (e.key === 'g') { gPending = true; clearTimeout(gTimer); gTimer = setTimeout(() => gPending = false, 1200); return; }
    if (e.key === '?') { e.preventDefault(); shortcutsOpen() ? closeShortcuts() : openShortcuts(); return; }
    if (e.key === 'n') { e.preventDefault(); go('/tasks/index.php?new=1'); return; }
  });
})();
