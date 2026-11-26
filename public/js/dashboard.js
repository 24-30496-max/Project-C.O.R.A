/* Live dashboard: polls the Dashboard API and updates the page in place. */
(function () {
  'use strict';
  var root = document.getElementById('live');
  if (!root) { return; }

  // Position the target-range bands (set with the style API, which the strict CSP allows).
  document.querySelectorAll('[data-band]').forEach(function (b) {
    var p = b.getAttribute('data-band').split(':');
    b.style.left = p[0] + '%';
    b.style.width = p[1] + '%';
  });

  var url = root.getAttribute('data-url');
  var unitF = root.getAttribute('data-temp-unit') === 'f';
  var timer = null;

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function fmtValue(m) {
    if (m.value === null || m.value === undefined) { return '–'; }
    var v = Number(m.value);
    if (m.key === 'temperature_c' && unitF) { v = v * 9 / 5 + 32; }
    if (m.key === 'light_lux') { return v >= 1000 ? (v / 1000).toFixed(1) + 'k' : String(Math.round(v)); }
    if (m.key === 'water_distance_cm' || m.key === 'temperature_c' || m.key === 'humidity_pct') { return v.toFixed(1); }
    return String(Math.round(v));
  }
  function unitLabel(m) {
    if (m.key === 'temperature_c') { return unitF ? '°F' : '°C'; }
    return m.unit || '';
  }
  function pos(m, v) {
    var s = m.scale, lo = s.min, hi = s.max;
    if (s.log) { lo = 0; hi = Math.log10(hi + 1); v = Math.log10(Math.max(v, 0) + 1); }
    return Math.max(0, Math.min(100, ((v - lo) / (hi - lo)) * 100));
  }
  function ago(sec) {
    if (sec === null) { return 'never'; }
    if (sec < 10) { return 'just now'; }
    if (sec < 60) { return sec + ' seconds ago'; }
    if (sec < 3600) { return Math.round(sec / 60) + ' minutes ago'; }
    return Math.round(sec / 3600) + ' hours ago';
  }

  function render(d) {
    var dev = d.device;
    var bar = $('#conn');
    if (bar) {
      var text, cls = 'banner';
      if (!dev.exists) { text = 'No controller has connected yet.'; cls += ' banner-offline'; }
      else if (!dev.online) { text = 'Controller offline. Last reading ' + ago(dev.age_seconds) + '. Values below are the last known ones.'; cls += ' banner-offline'; }
      else { text = 'Controller online. Last reading ' + ago(dev.age_seconds) + '.'; }
      bar.className = cls;
      bar.textContent = text;
    }
    var sim = $('#sim');
    if (sim) { sim.hidden = !(dev.exists && dev.is_simulator); }
    var lock = $('#locked');
    if (lock) { lock.hidden = !dev.emergency_locked; }

    d.metrics.forEach(function (m) {
      var card = document.querySelector('[data-metric="' + m.key + '"]');
      if (!card) { return; }
      card.setAttribute('data-status', m.status);
      $('[data-v]', card).textContent = fmtValue(m);
      $('[data-u]', card).textContent = m.value === null ? '' : unitLabel(m);
      var chip = $('[data-chip]', card);
      chip.textContent = m.status_text;
      chip.className = 'chip' + (m.status === 'ok' ? '' : (m.status === 'low' || m.status === 'high') ? ' chip-warn' : ' chip-mute');
      var marker = $('[data-marker]', card);
      if (marker) {
        if (m.value === null) { marker.hidden = true; } else { marker.hidden = false; marker.style.left = pos(m, m.value) + '%'; }
      }
    });

    d.equipment.forEach(function (e) {
      var el = document.querySelector('[data-equip="' + e.key + '"]');
      if (!el) { return; }
      var lamp = $('[data-lamp]', el);
      if (lamp) { lamp.classList.toggle('on', e.is_on); }
      var st = $('[data-state]', el);
      if (st) { st.textContent = e.state; }
      var pend = $('[data-pending]', el);
      if (pend) { pend.hidden = !e.pending; }
    });

    var list = $('#alert-list');
    if (list) {
      list.textContent = '';
      if (!d.alerts.length) {
        var ok = document.createElement('p');
        ok.className = 'empty';
        ok.textContent = 'No active alerts. Everything is within its target range.';
        list.appendChild(ok);
      }
      d.alerts.forEach(function (a) {
        var row = document.createElement('div');
        row.className = 'alert-row ' + a.severity;
        var t = document.createElement('div');
        var b = document.createElement('span');
        b.className = 'title';
        b.textContent = a.message;
        t.appendChild(b);
        if (a.detail) { var s = document.createElement('div'); s.className = 'small'; s.textContent = a.detail; t.appendChild(s); }
        row.appendChild(t);
        list.appendChild(row);
      });
    }
    var badge = $('#alert-count');
    if (badge) { badge.textContent = d.alerts.length; badge.hidden = d.alerts.length === 0; }
  }

  function poll() {
    fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error(String(r.status)); } return r.json(); })
      .then(render)
      .catch(function () {
        var bar = $('#conn');
        if (bar) { bar.className = 'banner banner-offline'; bar.textContent = 'Cannot reach the website right now. Retrying.'; }
      });
  }

  poll();
  timer = setInterval(poll, 5000);
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { clearInterval(timer); } else { poll(); timer = setInterval(poll, 5000); }
  });
})();
