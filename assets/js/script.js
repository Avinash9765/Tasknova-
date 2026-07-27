/* ==========================================================================
   TaskNova — Landing page scripts
   Modules: Loading screen · Dark mode · Navbar animation · Back to top ·
            Smooth scroll · Scroll reveal · Counter animation · Typing effect ·
            Testimonials slider · FAQ accordion
   Performance: single init, passive listeners, rAF-throttled scroll,
   debounced resize, IntersectionObserver (unobserve after fire),
   honours prefers-reduced-motion.
   ========================================================================== */
(function () {
  'use strict';

  var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $  = function (s, ctx) { return (ctx || document).querySelector(s); };
  var $$ = function (s, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(s)); };

  /* ---- tiny helpers ---- */
  function debounce(fn, wait) {
    var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, wait); };
  }
  function easeOutCubic(t) { return 1 - Math.pow(1 - t, 3); }

  /* ======================================================================
     1. LOADING SCREEN — fade out once the page is ready
     ====================================================================== */
  function initLoader() {
    var loader = $('#loader');
    if (!loader) return;
    var hide = function () {
      loader.classList.add('done');
      setTimeout(function () { if (loader.parentNode) loader.parentNode.removeChild(loader); }, 600);
    };
    // Hide shortly after load; fall back to a max wait so it never sticks.
    if (document.readyState === 'complete') { setTimeout(hide, 350); }
    else { window.addEventListener('load', function () { setTimeout(hide, 350); }); }
    setTimeout(hide, 3500); // safety net
  }

  /* ======================================================================
     2. DARK MODE — persisted, respects system preference
     ====================================================================== */
  function initTheme() {
    var root = document.documentElement;
    var btn = $('#themeToggle');
    var stored = null;
    try { stored = localStorage.getItem('tn_theme'); } catch (e) {}
    var initial = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    apply(initial);

    if (btn) {
      btn.addEventListener('click', function () {
        var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        apply(next);
        try { localStorage.setItem('tn_theme', next); } catch (e) {}
      });
    }
    function apply(theme) {
      root.setAttribute('data-bs-theme', theme);
      if (btn) {
        var icon = btn.querySelector('i');
        if (icon) icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
      }
    }
  }

  /* ======================================================================
     3+4. NAVBAR ANIMATION + BACK TO TOP — one rAF-throttled scroll handler
     ====================================================================== */
  function initScrollUI() {
    var nav = $('#navWrap');
    var toTop = $('#toTop');
    var ticking = false;

    function update() {
      var y = window.pageYOffset || document.documentElement.scrollTop;
      if (nav) nav.classList.toggle('scrolled', y > 30);
      if (toTop) toTop.classList.toggle('show', y > 500);
      ticking = false;
    }
    function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(update); } }

    update();
    window.addEventListener('scroll', onScroll, { passive: true });

    if (toTop) {
      toTop.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: REDUCED ? 'auto' : 'smooth' });
      });
    }
  }

  /* ======================================================================
     5. SMOOTH SCROLL — offset for the fixed navbar; closes mobile menu
     ====================================================================== */
  function initSmoothScroll() {
    var NAV_OFFSET = 74;
    $$('a[href^="#"]').forEach(function (a) {
      var id = a.getAttribute('href');
      if (id === '#' || id.length < 2) return;
      a.addEventListener('click', function (e) {
        var target = document.getElementById(id.slice(1));
        if (!target) return;
        e.preventDefault();
        var top = target.getBoundingClientRect().top + window.pageYOffset - NAV_OFFSET;
        window.scrollTo({ top: top, behavior: REDUCED ? 'auto' : 'smooth' });
        // Close the mobile nav if open (Bootstrap collapse)
        var panel = $('#nav');
        if (panel && panel.classList.contains('show') && window.bootstrap) {
          bootstrap.Collapse.getOrCreateInstance(panel).hide();
        }
      });
    });
  }

  /* ======================================================================
     6. SCROLL REVEAL — IntersectionObserver, unobserve after reveal
     ====================================================================== */
  function initReveal() {
    var els = $$('.reveal');
    if (REDUCED || !('IntersectionObserver' in window)) {
      els.forEach(function (el) { el.classList.add('in'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach(function (el) { io.observe(el); });
  }

  /* ======================================================================
     7. COUNTER ANIMATION — count up when the stats enter view
     ====================================================================== */
  function initCounters() {
    var counters = $$('.counter');
    if (!counters.length) return;

    function format(val, decimals) {
      return decimals ? val.toFixed(decimals) : Math.round(val).toString();
    }
    function run(el) {
      var to = parseFloat(el.getAttribute('data-to')) || 0;
      var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
      var suffix = el.getAttribute('data-suffix') || '';
      if (REDUCED) { el.textContent = format(to, decimals) + suffix; return; }
      var dur = 1600, start = null;
      function step(ts) {
        if (start === null) start = ts;
        var p = Math.min((ts - start) / dur, 1);
        el.textContent = format(to * easeOutCubic(p), decimals) + suffix;
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    }

    if (!('IntersectionObserver' in window)) { counters.forEach(run); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { run(en.target); io.unobserve(en.target); }
      });
    }, { threshold: 0.5 });
    counters.forEach(function (el) { io.observe(el); });
  }

  /* ======================================================================
     8. TYPING EFFECT — rotates words in the hero headline
     ====================================================================== */
  function initTyping() {
    var el = $('#typed');
    if (!el) return;
    var words = ['one place', 'one board', 'one home', 'one system'];
    if (REDUCED) { el.textContent = words[0]; return; }

    var wi = 0, ci = 0, deleting = false;
    el.textContent = '';
    el.classList.add('type-caret');

    function tick() {
      var word = words[wi];
      if (!deleting) {
        ci++;
        el.textContent = word.slice(0, ci);
        if (ci === word.length) { deleting = true; return setTimeout(tick, 1500); }
        setTimeout(tick, 90);
      } else {
        ci--;
        el.textContent = word.slice(0, ci);
        if (ci === 0) { deleting = false; wi = (wi + 1) % words.length; return setTimeout(tick, 350); }
        setTimeout(tick, 45);
      }
    }
    setTimeout(tick, 700);
  }

  /* ======================================================================
     9. TESTIMONIALS SLIDER — responsive per-view, dots, arrows,
        autoplay (pause on hover/focus), swipe, debounced resize
     ====================================================================== */
  function initSlider() {
    var track = $('#tTrack');
    var viewport = track ? track.parentElement : null;
    var prev = $('#tPrev'), next = $('#tNext'), dotsWrap = $('#tDots');
    if (!track || !viewport) return;

    var GAP = 24;
    var slides = $$('.tslide', track).length;
    var page = 0, pages = 1, autoTimer = null;

    function perView() {
      if (window.matchMedia('(max-width:640px)').matches) return 1;
      if (window.matchMedia('(max-width:991px)').matches) return 2;
      return 3;
    }
    function layout() {
      pages = Math.max(1, Math.ceil(slides / perView()));
      if (page > pages - 1) page = pages - 1;
      buildDots();
      go(page, true);
    }
    function go(p, instant) {
      page = (p + pages) % pages; // wrap
      var shift = page * (viewport.clientWidth + GAP);
      if (instant) { var t = track.style.transition; track.style.transition = 'none'; track.style.transform = 'translateX(' + (-shift) + 'px)'; void track.offsetWidth; track.style.transition = t; }
      else { track.style.transform = 'translateX(' + (-shift) + 'px)'; }
      if (dotsWrap) $$('button', dotsWrap).forEach(function (d, i) { d.classList.toggle('active', i === page); });
    }
    function buildDots() {
      if (!dotsWrap) return;
      dotsWrap.innerHTML = '';
      for (var i = 0; i < pages; i++) {
        (function (i) {
          var b = document.createElement('button');
          b.type = 'button';
          b.setAttribute('aria-label', 'Go to slide ' + (i + 1));
          if (i === page) b.className = 'active';
          b.addEventListener('click', function () { go(i); restart(); });
          dotsWrap.appendChild(b);
        })(i);
      }
    }
    function startAuto() {
      if (REDUCED) return;
      autoTimer = setInterval(function () { go(page + 1); }, 5000);
    }
    function stopAuto() { if (autoTimer) { clearInterval(autoTimer); autoTimer = null; } }
    function restart() { stopAuto(); startAuto(); }

    if (next) next.addEventListener('click', function () { go(page + 1); restart(); });
    if (prev) prev.addEventListener('click', function () { go(page - 1); restart(); });

    // pause on hover / focus
    ['mouseenter', 'focusin'].forEach(function (ev) { viewport.addEventListener(ev, stopAuto); });
    ['mouseleave', 'focusout'].forEach(function (ev) { viewport.addEventListener(ev, startAuto); });

    // swipe
    var x0 = null;
    viewport.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    viewport.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) { go(page + (dx < 0 ? 1 : -1)); restart(); }
      x0 = null;
    }, { passive: true });

    window.addEventListener('resize', debounce(layout, 150));
    layout();
    startAuto();
  }

  /* ======================================================================
     10. FAQ ACCORDION — single-open, smooth max-height, keyboard friendly
     ====================================================================== */
  function initFaq() {
    var items = $$('#faqList .faq-item');
    if (!items.length) return;

    function close(item) {
      item.classList.remove('open');
      var a = $('.faq-a', item), q = $('.faq-q', item);
      if (a) a.style.maxHeight = null;
      if (q) q.setAttribute('aria-expanded', 'false');
    }
    function open(item) {
      item.classList.add('open');
      var a = $('.faq-a', item), q = $('.faq-q', item);
      if (a) a.style.maxHeight = a.scrollHeight + 'px';
      if (q) q.setAttribute('aria-expanded', 'true');
    }
    items.forEach(function (item) {
      var q = $('.faq-q', item);
      if (!q) return;
      q.addEventListener('click', function () {
        var isOpen = item.classList.contains('open');
        items.forEach(close);
        if (!isOpen) open(item);
      });
    });
    // keep the open panel sized correctly after a resize (text reflow)
    window.addEventListener('resize', debounce(function () {
      var openItem = $('#faqList .faq-item.open');
      if (openItem) { var a = $('.faq-a', openItem); if (a) a.style.maxHeight = a.scrollHeight + 'px'; }
    }, 150));
  }

  /* ======================================================================
     11. MISC — current year
     ====================================================================== */
  function initMisc() {
    var yr = $('#yr');
    if (yr) yr.textContent = new Date().getFullYear();
  }

  /* ---- boot ---- */
  function boot() {
    initLoader();
    initTheme();
    initScrollUI();
    initSmoothScroll();
    initReveal();
    initCounters();
    initTyping();
    initSlider();
    initFaq();
    initMisc();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
