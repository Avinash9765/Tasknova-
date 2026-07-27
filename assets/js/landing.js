/**
 * TaskNova — Landing hero: subtle cursor parallax.
 * Sets --px/--py on [data-depth] elements; CSS applies them via the
 * independent `translate` property so it composes with the float keyframes.
 * Skipped entirely for prefers-reduced-motion and on touch/coarse pointers.
 */
(function () {
  'use strict';
  var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var COARSE = window.matchMedia('(pointer: coarse)').matches;
  if (REDUCED || COARSE) return;

  var hero = document.getElementById('hero');
  var visual = document.getElementById('heroVisual');
  if (!hero || !visual) return;
  var items = visual.querySelectorAll('[data-depth]');
  if (!items.length) return;

  var tx = 0, ty = 0, cx = 0, cy = 0, raf = null;

  function onMove(e) {
    var r = hero.getBoundingClientRect();
    tx = (e.clientX - r.left) / r.width - 0.5;
    ty = (e.clientY - r.top) / r.height - 0.5;
    if (!raf) raf = requestAnimationFrame(apply);
  }
  function apply() {
    raf = null;
    cx += (tx - cx) * 0.12;
    cy += (ty - cy) * 0.12;
    for (var i = 0; i < items.length; i++) {
      var d = parseFloat(items[i].getAttribute('data-depth')) || 1;
      items[i].style.setProperty('--px', (cx * d * 9).toFixed(2) + 'px');
      items[i].style.setProperty('--py', (cy * d * 9).toFixed(2) + 'px');
    }
    if (Math.abs(tx - cx) > 0.001 || Math.abs(ty - cy) > 0.001) raf = requestAnimationFrame(apply);
  }
  hero.addEventListener('mousemove', onMove, { passive: true });
  hero.addEventListener('mouseleave', function () { tx = 0; ty = 0; if (!raf) raf = requestAnimationFrame(apply); });
})();
