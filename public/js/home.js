/* Batch 6: landing-page components. Vanilla JS, no libraries, no inline scripts (strict CSP).
   Every component works as plain readable HTML first; this file only adds behaviour. */
(function () {
  'use strict';

  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  /* ---------- Carousels (project showcase + blueprint viewer) ---------- */
  $$('[data-carousel]').forEach(function (root) {
    var slides = $$('[data-slide]', root);
    if (slides.length < 2) { return; }
    var dots = $$('[data-dot]', root);
    var counter = $('[data-counter]', root);
    var prev = $('[data-prev]', root);
    var next = $('[data-next]', root);
    var delay = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
    var index = 0;
    var timer = null;
    var paused = false;

    function show(i) {
      index = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.classList.toggle('is-active', n === index); });
      dots.forEach(function (d, n) {
        d.classList.toggle('is-active', n === index);
        if (d.getAttribute('role') === 'tab') { d.setAttribute('aria-selected', n === index ? 'true' : 'false'); }
      });
      if (counter) { counter.textContent = (index + 1) + ' / ' + slides.length; }
    }
    function stop() { if (timer) { window.clearInterval(timer); timer = null; } }
    function start() {
      stop();
      if (delay && !reduced && !paused && !document.hidden) {
        timer = window.setInterval(function () { show(index + 1); }, delay);
      }
    }

    root.classList.add('is-ready');
    show(0);

    if (prev) { prev.addEventListener('click', function () { show(index - 1); start(); }); }
    if (next) { next.addEventListener('click', function () { show(index + 1); start(); }); }
    dots.forEach(function (d, n) { d.addEventListener('click', function () { show(n); start(); }); });
    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { show(index - 1); start(); }
      else if (e.key === 'ArrowRight') { show(index + 1); start(); }
    });
    root.addEventListener('mouseenter', function () { paused = true; stop(); });
    root.addEventListener('mouseleave', function () { paused = false; start(); });
    root.addEventListener('focusin', function () { paused = true; stop(); });
    root.addEventListener('focusout', function () { paused = false; start(); });
    document.addEventListener('visibilitychange', function () { if (document.hidden) { stop(); } else { start(); } });
    start();
  });

  /* ---------- Quick-jump sticky sub-navbar ---------- */
  var subnav = $('[data-subnav]');
  if (subnav) {
    var links = $$('[data-subnav-link]', subnav);
    var targets = links.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });

    links.forEach(function (a, n) {
      a.addEventListener('click', function (e) {
        var t = targets[n];
        if (!t) { return; }
        e.preventDefault();
        t.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
        try { if (history.replaceState) { history.replaceState(null, '', '#' + t.id); } } catch (err) { /* keep scrolling even if the URL cannot be updated */ }
      });
    });

    var ticking = false;
    function markActive() {
      ticking = false;
      var offset = (subnav.offsetHeight || 48) + 120;
      var current = -1;
      targets.forEach(function (t, n) { if (t && t.getBoundingClientRect().top - offset <= 0) { current = n; } });
      links.forEach(function (a, n) {
        a.classList.toggle('is-active', n === current);
        if (n === current) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
      });
      var active = links[current];
      if (active && subnav.scrollWidth > subnav.clientWidth) {
        var list = active.closest('ul');
        if (list) { list.scrollLeft = active.offsetLeft - 16; }
      }
    }
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; window.requestAnimationFrame(markActive); }
    }, { passive: true });
    markActive();
  }

  /* ---------- Diagram lightbox ---------- */
  var box = $('[data-lightbox]');
  var body = box ? $('[data-lb-body]', box) : null;
  if (box && typeof box.showModal === 'function') {
    $$('[data-zoom]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var media = $('.cx-img, .cx-slot', btn);
        var fig = btn.closest('figure');
        var cap = fig ? $('[data-caption]', fig) : null;
        body.innerHTML = '';
        body.classList.remove('is-zoomed');
        if (media) { body.appendChild(media.cloneNode(true)); }
        $('[data-lb-caption]', box).textContent = cap ? cap.textContent : '';
        box.showModal();
      });
    });
    body.addEventListener('click', function (e) {
      if (e.target.classList && e.target.classList.contains('cx-img')) { body.classList.toggle('is-zoomed'); }
    });
    $('[data-lb-close]', box).addEventListener('click', function () { box.close(); });
    box.addEventListener('click', function (e) { if (e.target === box) { box.close(); } });
  } else {
    $$('.cx-zoom-hint').forEach(function (h) { h.hidden = true; });
  }

  /* ---------- 4-step data-flow stepper ---------- */
  $$('[data-stepper]').forEach(function (root) {
    var steps = $$('[data-step]', root);
    var panels = $$('[data-step-panel]', root);
    function select(i) {
      steps.forEach(function (s, n) {
        s.classList.toggle('is-active', n === i);
        s.setAttribute('aria-selected', n === i ? 'true' : 'false');
      });
      panels.forEach(function (p, n) { p.hidden = n !== i; });
    }
    steps.forEach(function (s, n) {
      s.addEventListener('click', function () { select(n); });
      s.addEventListener('keydown', function (e) {
        var to = e.key === 'ArrowRight' ? n + 1 : e.key === 'ArrowLeft' ? n - 1 : null;
        if (to !== null && steps[to]) { select(to); steps[to].focus(); }
      });
    });
    select(0);
  });

  /* ---------- 45-second fail-safe simulator ---------- */
  $$('[data-failsafe]').forEach(function (root) {
    var btn = $('[data-fs-toggle]', root);
    var pill = $('[data-fs-pill]', root);
    var pillText = $('[data-fs-pill-text]', root);
    var states = $$('[data-act-state]', root);
    var whys = $$('[data-act-why]', root);
    var tones = ['is-auto', 'is-off', 'is-on', 'is-sched', 'is-hold'];
    var failing = false;

    function render() {
      root.classList.toggle('is-fail', failing);
      pill.classList.toggle('is-online', !failing);
      pill.classList.toggle('is-offline', failing);
      pillText.textContent = failing ? '45 s offline · Local Fail-Safe Mode' : 'Normal · Online Auto Mode';
      btn.setAttribute('aria-pressed', failing ? 'true' : 'false');
      btn.textContent = failing ? 'Restore Wi-Fi / Server connection' : 'Simulate Wi-Fi / Server Drop (45s)';
      states.forEach(function (s) {
        tones.forEach(function (t) { s.classList.remove(t); });
        s.classList.add(failing ? 'is-' + s.getAttribute('data-fail-tone') : 'is-auto');
        s.textContent = failing ? s.getAttribute('data-fail') : s.getAttribute('data-normal');
      });
      whys.forEach(function (w) {
        w.textContent = failing ? w.getAttribute('data-fail-why') : w.getAttribute('data-normal-why');
      });
    }
    btn.addEventListener('click', function () { failing = !failing; render(); });
    render();
  });

  /* ---------- Hardware cards: click to pin open (hover also previews in CSS) ---------- */
  $$('[data-hw]').forEach(function (card) {
    var head = $('.cx-hw-head', card);
    head.addEventListener('click', function () {
      var open = card.classList.toggle('is-open');
      head.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  /* ---------- Accordion FAQs ---------- */
  $$('[data-accordion]').forEach(function (root) {
    root.classList.add('is-ready');
    $$('.cx-acc-item', root).forEach(function (item) {
      var btn = $('.cx-acc-btn', item);
      btn.addEventListener('click', function () {
        var open = item.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    });
  });

  /* ---------- Client portrait: gentle pointer tilt ---------- */
  var fine = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
  if (fine && !reduced) {
    $$('[data-tilt]').forEach(function (wrap) {
      wrap.addEventListener('pointermove', function (e) {
        var r = wrap.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - 0.5;
        var y = (e.clientY - r.top) / r.height - 0.5;
        wrap.style.setProperty('--ry', (x * 14).toFixed(1) + 'deg');
        wrap.style.setProperty('--rx', (-y * 14).toFixed(1) + 'deg');
      });
      wrap.addEventListener('pointerleave', function () {
        wrap.style.removeProperty('--rx');
        wrap.style.removeProperty('--ry');
      });
    });
  }

  /* ---------- Live public snapshot (read-only) ---------- */
  $$('[data-snapshot]').forEach(function (root) {
    var url = root.getAttribute('data-url');
    var every = parseInt(root.getAttribute('data-interval'), 10) || 20000;
    var pill = $('[data-snap-pill]', root);
    var pillText = $('[data-snap-pill-text]', root);
    var note = $('[data-snap-note]', root);
    var fmt = {
      temperature_c: function (v) { return Number(v).toFixed(1); },
      humidity_pct: function (v) { return Math.round(v).toString(); },
      soil_raw: function (v) { return Math.round(v).toLocaleString('en-US'); },
      light_lux: function (v) { return Math.round(v).toLocaleString('en-US'); },
      water_distance_cm: function (v) { return Number(v).toFixed(1); },
      gas_raw: function (v) { return Math.round(v).toLocaleString('en-US'); }
    };

    function apply(d) {
      Object.keys(fmt).forEach(function (k) {
        var el = $('[data-snap="' + k + '"]', root);
        if (el && d.metrics && d.metrics[k] !== null && d.metrics[k] !== undefined) { el.textContent = fmt[k](d.metrics[k]); }
      });
      pill.classList.toggle('is-online', !!d.online);
      pill.classList.toggle('is-offline', !d.online);
      pillText.textContent = d.online ? 'Controller Online' : 'Controller Offline (45s Fail-Safe)';
      if (note) {
        var base = d.demo ? 'Demo baseline values: no controller has reported yet.' : d.simulated ? 'Values come from the demo simulator.' : 'Latest reading from the greenhouse controller.';
        note.textContent = base + ' Read-only view. Controls are for signed-in staff only.';
      }
    }
    function poll() {
      if (document.hidden || !url) { return; }
      fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) { if (d) { apply(d); } })
        .catch(function () {});
    }
    window.setInterval(poll, every);
  });
})();
