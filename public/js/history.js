/* History charts: hand-drawn SVG from the Dashboard API. */
(function () {
  'use strict';
  var root = document.getElementById('history');
  if (!root) { return; }

  var NS = 'http://www.w3.org/2000/svg';
  var url = root.getAttribute('data-url');
  var unitF = root.getAttribute('data-temp-unit') === 'f';
  var metric = root.getAttribute('data-first');
  var range = root.getAttribute('data-range');
  var holder = document.getElementById('chart');
  var statsEl = document.getElementById('stats');
  var labels = JSON.parse(root.getAttribute('data-labels'));

  function el(name, attrs, text) {
    var n = document.createElementNS(NS, name);
    Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (text !== undefined) { n.textContent = text; }
    return n;
  }
  function conv(v) { return (metric === 'temperature_c' && unitF) ? v * 9 / 5 + 32 : v; }
  function unit() { return metric === 'temperature_c' ? (unitF ? '°F' : '°C') : (labels[metric].unit || ''); }
  function nice(v) { return Math.abs(v) >= 100 ? String(Math.round(v)) : v.toFixed(1); }
  function fmtTime(d) {
    return range === '7d'
      ? d.toLocaleDateString([], { weekday: 'short' }) + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
      : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function draw(data) {
    holder.textContent = '';
    var pts = data.points;
    if (!pts.length) {
      var p = document.createElement('p');
      p.className = 'empty';
      p.textContent = 'No readings for this period yet. Start the controller or the demo simulator and check back.';
      holder.appendChild(p);
      statsEl.textContent = '';
      return;
    }

    var W = 760, H = 320, L = 52, R = 14, T = 14, B = 34;
    var xs = pts.map(function (p) { return new Date(p.t).getTime(); });
    var ys = pts.map(function (p) { return conv(p.v); });
    var tgt = data.target || {};
    var tmin = tgt.min !== null && tgt.min !== undefined ? conv(tgt.min) : null;
    var tmax = tgt.max !== null && tgt.max !== undefined ? conv(tgt.max) : null;

    var lo = Math.min.apply(null, ys), hi = Math.max.apply(null, ys);
    if (tmin !== null) { lo = Math.min(lo, tmin); }
    if (tmax !== null) { hi = Math.max(hi, tmax); }
    if (lo === hi) { lo -= 1; hi += 1; }
    var pad = (hi - lo) * 0.08; lo -= pad; hi += pad;

    var x0 = xs[0], x1 = xs[xs.length - 1] === xs[0] ? xs[0] + 1 : xs[xs.length - 1];
    var X = function (t) { return L + ((t - x0) / (x1 - x0)) * (W - L - R); };
    var Y = function (v) { return T + (1 - (v - lo) / (hi - lo)) * (H - T - B); };

    var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': labels[metric].label + ' over the selected period' });

    if (tmin !== null || tmax !== null) {
      var top = tmax !== null ? Y(tmax) : T, bot = tmin !== null ? Y(tmin) : H - B;
      svg.appendChild(el('rect', { x: L, y: top, width: W - L - R, height: Math.max(0, bot - top), class: 'ch-target' }));
    }
    for (var i = 0; i <= 4; i++) {
      var v = lo + ((hi - lo) * i) / 4, y = Y(v);
      svg.appendChild(el('line', { x1: L, x2: W - R, y1: y, y2: y, class: 'ch-axis' }));
      svg.appendChild(el('text', { x: L - 8, y: y + 4, 'text-anchor': 'end', class: 'ch-text' }, nice(v)));
    }
    for (var j = 0; j <= 4; j++) {
      var t = x0 + ((x1 - x0) * j) / 4;
      svg.appendChild(el('text', { x: X(t), y: H - 10, 'text-anchor': j === 0 ? 'start' : j === 4 ? 'end' : 'middle', class: 'ch-text' }, fmtTime(new Date(t))));
    }

    var d = pts.map(function (p, k) { return (k ? 'L' : 'M') + X(xs[k]).toFixed(1) + ' ' + Y(ys[k]).toFixed(1); }).join(' ');
    svg.appendChild(el('path', { d: d + ' L' + X(xs[xs.length - 1]).toFixed(1) + ' ' + (H - B) + ' L' + X(xs[0]).toFixed(1) + ' ' + (H - B) + ' Z', class: 'ch-area' }));
    svg.appendChild(el('path', { d: d, class: 'ch-line' }));
    if (pts.length === 1) { svg.appendChild(el('circle', { cx: X(xs[0]), cy: Y(ys[0]), r: 4, fill: '#2e7b4e' })); }
    holder.appendChild(svg);

    var s = data.stats;
    statsEl.textContent = '';
    [['Lowest', conv(s.min)], ['Average', conv(s.avg)], ['Highest', conv(s.max)]].forEach(function (row) {
      var box = document.createElement('div'); box.className = 'stat';
      var n = document.createElement('div'); n.className = 'n'; n.textContent = nice(row[1]) + ' ' + unit();
      var l = document.createElement('div'); l.className = 'l'; l.textContent = row[0];
      box.appendChild(n); box.appendChild(l); statsEl.appendChild(box);
    });
  }

  function load() {
    holder.setAttribute('aria-busy', 'true');
    fetch(url + '?metric=' + encodeURIComponent(metric) + '&range=' + encodeURIComponent(range), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); })
      .then(draw)
      .catch(function () { holder.textContent = 'The history could not be loaded. Refresh the page to try again.'; })
      .then(function () { holder.removeAttribute('aria-busy'); });
  }

  function bind(group, attr, set) {
    document.querySelectorAll(group + ' button').forEach(function (b) {
      b.addEventListener('click', function () {
        set(b.getAttribute(attr));
        document.querySelectorAll(group + ' button').forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
        document.getElementById('chart-title').textContent = labels[metric].label;
        load();
      });
    });
  }
  bind('#metric-tabs', 'data-metric', function (v) { metric = v; });
  bind('#range-tabs', 'data-range', function (v) { range = v; });
  window.addEventListener('cora:telemetry', function () { load(); });
  window.addEventListener('cora:equipment-command', function () { load(); });
  document.getElementById('chart-title').textContent = labels[metric].label;
  load();
})();
