/**
 * TaskNova — Focus Mode + Pomodoro timer.
 * Runs entirely client-side and persists to localStorage keyed on an
 * absolute end-timestamp, so the countdown survives page navigation
 * (this is a multi-page app). A mini pill keeps the timer visible after
 * you close the overlay. Exposes window.tnFocusOpen() for the palette.
 */
(function () {
  'use strict';
  const el = (id) => document.getElementById(id);
  const overlay = el('tnFocus');
  const openBtn = el('tnFocusOpenBtn');
  const pill = el('tnPomoPill');
  if (!overlay || !pill) return;

  const timeEl = el('tnFocusTime'), ringEl = el('tnFocusRing'), modeEl = el('tnFocusMode');
  const toggleBtn = el('tnFocusToggle'), resetBtn = el('tnFocusReset'), skipBtn = el('tnFocusSkip');
  const taskEl = el('tnFocusTask'), sessionsEl = el('tnFocusSessions');
  const workEl = el('tnFocusWork'), breakEl = el('tnFocusBreak');
  const pillTime = el('tnPomoPillTime');
  const KEY = 'tn_focus';
  const CIRC = 2 * Math.PI * 110;
  ringEl.style.strokeDasharray = CIRC;

  const DEFAULT = { mode: 'work', running: false, endsAt: 0, remaining: 25 * 60 * 1000,
    doneWork: 0, task: '', workMin: 25, breakMin: 5 };

  let s = load();
  let ticker = null;
  let audioCtx = null;

  function load() {
    try { const j = JSON.parse(localStorage.getItem(KEY)); if (j && typeof j === 'object') return Object.assign({}, DEFAULT, j); }
    catch (e) {}
    return Object.assign({}, DEFAULT);
  }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} }

  const segMs = (mode) => (mode === 'work' ? s.workMin : s.breakMin) * 60 * 1000;
  const remainingMs = () => s.running ? Math.max(0, s.endsAt - Date.now()) : s.remaining;

  function fmt(ms) {
    const t = Math.ceil(ms / 1000);
    return String(Math.floor(t / 60)).padStart(2, '0') + ':' + String(t % 60).padStart(2, '0');
  }

  /* ---------- rendering ---------- */
  function render() {
    const rem = remainingMs();
    const total = segMs(s.mode);
    const frac = total > 0 ? Math.max(0, Math.min(1, rem / total)) : 0;
    timeEl.textContent = fmt(rem);
    pillTime.textContent = fmt(rem);
    ringEl.style.strokeDashoffset = CIRC * (1 - frac);

    const isBreak = s.mode === 'break';
    modeEl.textContent = isBreak ? 'Break — recharge' : 'Focus session';
    overlay.classList.toggle('is-break', isBreak);
    document.documentElement.classList.toggle('focus-active', !overlay.hasAttribute('hidden'));

    toggleBtn.innerHTML = s.running
      ? '<i class="bi bi-pause-fill"></i> <span>Pause</span>'
      : '<i class="bi bi-play-fill"></i> <span>' + (rem < total ? 'Resume' : 'Start') + '</span>';

    // session dots (4 per long cycle)
    let dots = '';
    const inCycle = s.doneWork % 4;
    for (let i = 0; i < 4; i++) dots += `<span class="tn-pomo-seg${i < inCycle ? ' on' : ''}"></span>`;
    sessionsEl.innerHTML = dots + `<span class="tn-pomo-count">${s.doneWork} done</span>`;

    // mini pill visible only when running and overlay closed
    const showPill = s.running && overlay.hasAttribute('hidden');
    pill.hidden = !showPill;
    pill.classList.toggle('is-break', isBreak);
  }

  /* ---------- timer loop ---------- */
  function startTicker() { stopTicker(); ticker = setInterval(tick, 250); }
  function stopTicker() { if (ticker) { clearInterval(ticker); ticker = null; } }
  function tick() {
    if (s.running && remainingMs() <= 0) { complete(); return; }
    render();
  }

  function start() {
    if (s.running) return;
    s.endsAt = Date.now() + (s.remaining > 0 ? s.remaining : segMs(s.mode));
    s.running = true;
    save(); render(); startTicker(); primeAudio();
  }
  function pause() {
    if (!s.running) return;
    s.remaining = remainingMs(); s.running = false;
    save(); render(); stopTicker();
  }
  function reset() {
    s.running = false; s.remaining = segMs(s.mode); s.endsAt = 0;
    save(); render(); stopTicker();
  }
  function advance(auto) {
    if (s.mode === 'work') { s.doneWork++; s.mode = 'break'; }
    else { s.mode = 'work'; }
    s.running = false; s.remaining = segMs(s.mode); s.endsAt = 0;
    save(); render(); stopTicker();
    if (auto) { chime(); notify(s.mode === 'break' ? 'Focus complete — take a break' : 'Break over — back to focus'); }
  }
  function complete() { advance(true); }
  function skip() { advance(false); }

  /* ---------- feedback: sound + notification ---------- */
  function primeAudio() { try { audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)(); if (audioCtx.state === 'suspended') audioCtx.resume(); } catch (e) {} }
  function chime() {
    try {
      if (!audioCtx) return;
      [0, 0.18].forEach((t, i) => {
        const o = audioCtx.createOscillator(), g = audioCtx.createGain();
        o.frequency.value = i ? 880 : 660; o.type = 'sine';
        o.connect(g); g.connect(audioCtx.destination);
        const at = audioCtx.currentTime + t;
        g.gain.setValueAtTime(0.0001, at);
        g.gain.exponentialRampToValueAtTime(0.25, at + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, at + 0.16);
        o.start(at); o.stop(at + 0.17);
      });
    } catch (e) {}
  }
  function notify(msg) {
    if (typeof showToast === 'function') showToast(msg, 'success');
    try {
      if ('Notification' in window && Notification.permission === 'granted') new Notification('TaskNova', { body: msg });
    } catch (e) {}
  }

  /* ---------- open / close ---------- */
  function open() {
    overlay.removeAttribute('hidden');
    requestAnimationFrame(() => overlay.classList.add('show'));
    render();
    try { if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission(); } catch (e) {}
  }
  function close() { overlay.classList.remove('show'); setTimeout(() => { overlay.setAttribute('hidden', ''); render(); }, 220); }
  window.tnFocusOpen = open;

  /* ---------- events ---------- */
  openBtn?.addEventListener('click', open);
  el('tnFocusClose')?.addEventListener('click', close);
  pill.addEventListener('click', open);
  toggleBtn.addEventListener('click', () => s.running ? pause() : start());
  resetBtn.addEventListener('click', reset);
  skipBtn.addEventListener('click', skip);
  taskEl.addEventListener('input', () => { s.task = taskEl.value; save(); });
  overlay.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

  function applyDuration(which) {
    const v = Math.max(1, Math.min(which === 'work' ? 90 : 30, parseInt(which === 'work' ? workEl.value : breakEl.value) || (which === 'work' ? 25 : 5)));
    if (which === 'work') s.workMin = v; else s.breakMin = v;
    if (!s.running && s.mode === which) s.remaining = segMs(s.mode); // reflect immediately if idle on that mode
    save(); render();
  }
  workEl.addEventListener('change', () => applyDuration('work'));
  breakEl.addEventListener('change', () => applyDuration('break'));

  /* ---------- restore on load ---------- */
  taskEl.value = s.task || '';
  workEl.value = s.workMin; breakEl.value = s.breakMin;
  if (s.running) {
    if (remainingMs() <= 0) { advance(true); }   // finished while we were away
    else { startTicker(); }
  }
  // prefill focus task from ?focus=... (used by "Focus on this task" links)
  try {
    const qf = new URLSearchParams(location.search).get('focus');
    if (qf) { s.task = qf; taskEl.value = qf; save(); if (overlay.hasAttribute('hidden')) open(); }
  } catch (e) {}
  render();
})();
