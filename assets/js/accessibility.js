/**
 * TaskNova — Accessibility helpers.
 * 1. Skip-to-content link focuses the main region.
 * 2. Keyboard focus is trapped inside whichever overlay is open
 *    (command palette, focus mode, shortcuts, AI panel, customizer),
 *    and restored to the trigger when it closes — meeting WCAG 2.4.3.
 */
(function () {
  'use strict';

  /* ---- Skip link → main content ---- */
  const main = document.querySelector('.app-shell');
  if (main) { if (!main.id) main.id = 'tnMain'; main.setAttribute('tabindex', '-1'); }
  document.querySelector('.skip-link')?.addEventListener('click', (e) => {
    if (!main) return;
    e.preventDefault();
    main.focus();
    main.scrollIntoView({ block: 'start' });
  });

  /* ---- Focus trap for open overlays ---- */
  const OPEN_SELECTORS = '.tn-cmdk:not([hidden]), .tn-focus:not([hidden]), .tn-shortcuts:not([hidden]), .tn-ai.open, .tn-customizer.open';
  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';
  const openOverlay = () => document.querySelector(OPEN_SELECTORS);
  const visible = (el) => el.offsetParent !== null || el === document.activeElement;

  // Remember what had focus before an overlay opened, restore on close.
  let lastFocused = null;
  let wasOpen = null;
  const poll = () => {
    const now = openOverlay();
    if (now && !wasOpen) { lastFocused = document.activeElement; }
    else if (!now && wasOpen && lastFocused && typeof lastFocused.focus === 'function') {
      lastFocused.focus(); lastFocused = null;
    }
    wasOpen = now;
  };
  // Cheap observer: react to class/attribute flips on the known overlays.
  const mo = new MutationObserver(poll);
  document.querySelectorAll('.tn-cmdk, .tn-focus, .tn-shortcuts, .tn-ai, .tn-customizer').forEach(el =>
    mo.observe(el, { attributes: true, attributeFilter: ['class', 'hidden'] }));

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab') return;
    const dlg = openOverlay();
    if (!dlg) return;
    const items = Array.from(dlg.querySelectorAll(FOCUSABLE)).filter(visible);
    if (!items.length) return;
    const first = items[0], last = items[items.length - 1];
    if (!dlg.contains(document.activeElement)) { e.preventDefault(); first.focus(); return; }
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }, true);
})();
