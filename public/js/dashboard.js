/* Live dashboard: polls the Dashboard API and updates Apache ECharts + DOM in place. */
(function () {
  'use strict';
  var root = document.getElementById('live');
  if (!root) { return; }

  var url = root.getAttribute('data-url');
  var unitF = root.getAttribute('data-temp-unit') === 'f';
  var timer = null;
  var charts = {};
  var sparkHistory = { soil_raw: [], light_lux: [] };
  var MAX_SPARK_POINTS = 24;

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function toDisplayTemp(c) { return c === null || c === undefined ? null : (unitF ? c * 9 / 5 + 32 : c); }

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

  function statusColor(status) {
    if (status === 'critical') { return '#b3262f'; }
    if (status === 'low' || status === 'high') { return '#b56d00'; }
    return '#1c7a50';
  }

  function ago(sec) {
    if (sec === null) { return 'never'; }
    if (sec < 10) { return 'just now'; }
    if (sec < 60) { return sec + ' seconds ago'; }
    if (sec < 3600) { return Math.round(sec / 60) + ' minutes ago'; }
    return Math.round(sec / 3600) + ' hours ago';
  }

  function getChart(key) {
    if (typeof window.echarts === 'undefined') { return null; }
    if (charts[key]) { return charts[key]; }
    var el = document.querySelector('[data-chart="' + key + '"]');
    if (!el) { return null; }
    var instance = window.echarts.init(el, null, { renderer: 'canvas' });
    charts[key] = instance;
    return instance;
  }

  function buildArcGaugeOption(m) {
    var hasValue = m.value !== null && m.value !== undefined;
    var isTemp = m.key === 'temperature_c';
    var sMin = isTemp ? toDisplayTemp(Number(m.scale.min)) : Number(m.scale.min);
    var sMax = isTemp ? toDisplayTemp(Number(m.scale.max)) : Number(m.scale.max);
    var tMin = m.min !== null && m.min !== undefined ? (isTemp ? toDisplayTemp(Number(m.min)) : Number(m.min)) : null;
    var tMax = m.max !== null && m.max !== undefined ? (isTemp ? toDisplayTemp(Number(m.max)) : Number(m.max)) : null;
    var val = hasValue ? (isTemp ? toDisplayTemp(Number(m.value)) : Number(m.value)) : null;
    var span = Math.max(1, sMax - sMin);

    var stops = [];
    var loStop = tMin !== null ? Math.max(0.02, Math.min(0.95, (tMin - sMin) / span)) : null;
    var hiStop = tMax !== null ? Math.max(0.05, Math.min(0.98, (tMax - sMin) / span)) : null;

    if (loStop !== null) { stops.push([loStop, '#b56d00']); }
    if (hiStop !== null && (loStop === null || hiStop > loStop)) {
      stops.push([hiStop, '#13804f']);
      if (isTemp && hiStop < 0.88) {
        stops.push([Math.min(0.92, hiStop + 0.12), '#b56d00']);
        stops.push([1, '#b3262f']);
      } else {
        stops.push([1, '#b56d00']);
      }
    } else {
      stops.push([1, '#13804f']);
    }

    var unit = unitLabel(m);
    return {
      animationDurationUpdate: 450,
      tooltip: { show: false },
      series: [{
        type: 'gauge',
        startAngle: 195,
        endAngle: -15,
        center: ['50%', '74%'],
        radius: '108%',
        min: Math.round(sMin * 10) / 10,
        max: Math.round(sMax * 10) / 10,
        splitNumber: 4,
        axisLine: { lineStyle: { width: 10, color: stops } },
        pointer: { show: hasValue, length: '62%', width: 4, itemStyle: { color: '#134232' } },
        anchor: { show: hasValue, showAbove: true, size: 7, itemStyle: { color: '#134232' } },
        axisTick: { show: false },
        splitLine: { length: 7, distance: -10, lineStyle: { color: '#ffffff', width: 1.5 } },
        axisLabel: {
          distance: 13,
          color: '#5f6d72',
          fontSize: 10,
          fontFamily: 'JetBrains Mono, monospace',
          formatter: function (v) { return Math.round(v); }
        },
        detail: {
          valueAnimation: true,
          fontFamily: 'JetBrains Mono, monospace',
          fontSize: 12,
          fontWeight: 600,
          color: hasValue ? '#172328' : '#5f6d72',
          offsetCenter: [0, '20%'],
          formatter: function (v) {
            if (!hasValue) { return m.status === 'fault' ? 'Fault' : 'Standby'; }
            return Number(v).toFixed(1) + (unit ? ' ' + unit : '');
          }
        },
        data: [{ value: hasValue ? Math.round(val * 10) / 10 : Math.round(sMin * 10) / 10 }]
      }]
    };
  }

  function buildSparklineOption(m) {
    var hasValue = m.value !== null && m.value !== undefined;
    var buf = sparkHistory[m.key] || (sparkHistory[m.key] = []);
    if (hasValue) {
      buf.push(Number(m.value));
      if (buf.length > MAX_SPARK_POINTS) { buf.shift(); }
    }

    var seriesData = buf.length === 1 ? [buf[0], buf[0]] : buf.slice();
    var tMin = m.min !== null && m.min !== undefined ? Number(m.min) : null;
    var tMax = m.max !== null && m.max !== undefined ? Number(m.max) : null;

    var allVals = seriesData.slice();
    if (tMin !== null) { allVals.push(tMin); }
    if (tMax !== null) { allVals.push(tMax); }
    if (!allVals.length) {
      allVals.push(Number(m.scale.min) || 0, Number(m.scale.max) || 100);
    }
    var dMin = Math.min.apply(null, allVals);
    var dMax = Math.max.apply(null, allVals);
    var pad = Math.max(10, (dMax - dMin) * 0.18);
    var yMin = Math.max(0, Math.floor(dMin - pad));
    var yMax = Math.ceil(dMax + pad);

    var markAreaData = [];
    if (tMin !== null || tMax !== null) {
      markAreaData.push([
        { yAxis: tMin !== null ? tMin : yMin },
        { yAxis: tMax !== null ? tMax : yMax }
      ]);
    }

    var markLines = [];
    if (tMin !== null) { markLines.push({ yAxis: tMin }); }
    if (tMax !== null) { markLines.push({ yAxis: tMax }); }

    var lineColor = statusColor(m.status);
    return {
      animationDurationUpdate: 350,
      tooltip: { show: false },
      grid: { top: 10, right: 8, bottom: 18, left: 38 },
      xAxis: {
        type: 'category',
        boundaryGap: false,
        show: false,
        data: seriesData.length ? seriesData.map(function (_, i) { return i; }) : [0, 1]
      },
      yAxis: {
        type: 'value',
        min: yMin,
        max: yMax,
        splitNumber: 2,
        axisLine: { show: false },
        axisTick: { show: false },
        splitLine: { lineStyle: { color: '#e2dfd5', type: 'dashed' } },
        axisLabel: {
          color: '#5f6d72',
          fontSize: 10,
          fontFamily: 'JetBrains Mono, monospace',
          formatter: function (v) { return v >= 1000 ? (v / 1000).toFixed(1) + 'k' : Math.round(v); }
        }
      },
      series: [{
        type: 'line',
        smooth: 0.35,
        showSymbol: buf.length <= 2,
        symbolSize: 5,
        data: seriesData,
        lineStyle: { width: 2.2, color: lineColor },
        itemStyle: { color: lineColor },
        areaStyle: {
          color: new window.echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: m.status === 'ok' ? 'rgba(28, 122, 80, 0.28)' : 'rgba(181, 109, 0, 0.24)' },
            { offset: 1, color: 'rgba(246, 245, 241, 0.02)' }
          ])
        },
        markArea: markAreaData.length ? {
          silent: true,
          itemStyle: { color: 'rgba(197, 224, 110, 0.3)' },
          data: markAreaData
        } : undefined,
        markLine: markLines.length ? {
          silent: true,
          symbol: 'none',
          label: { show: false },
          lineStyle: { color: '#13804f', type: 'dashed', width: 1 },
          data: markLines
        } : undefined
      }]
    };
  }

  function buildTankOption(m) {
    var hasValue = m.value !== null && m.value !== undefined;
    var scaleMax = Number(m.scale.max) || 40;
    var val = hasValue ? Number(m.value) : scaleMax;
    var fillPct = hasValue ? Math.max(0, Math.min(100, (1 - val / scaleMax) * 100)) : 0;
    var lowPct = m.max !== null && m.max !== undefined
      ? Math.max(0, Math.min(100, (1 - Number(m.max) / scaleMax) * 100))
      : null;
    var isLow = hasValue && lowPct !== null && fillPct <= lowPct;

    return {
      animationDurationUpdate: 450,
      tooltip: { show: false },
      grid: { top: 10, right: 16, bottom: 10, left: 42 },
      xAxis: { type: 'category', data: ['Tank'], show: false },
      yAxis: {
        type: 'value',
        min: 0,
        max: 100,
        interval: 50,
        axisLine: { show: false },
        axisTick: { show: false },
        splitLine: { show: false },
        axisLabel: {
          color: '#5f6d72',
          fontSize: 10,
          fontFamily: 'JetBrains Mono, monospace',
          formatter: '{value}%'
        }
      },
      series: [{
        type: 'bar',
        data: [Math.round(fillPct)],
        barWidth: '56%',
        showBackground: true,
        backgroundStyle: {
          color: '#efede6',
          borderColor: '#cdc9bc',
          borderWidth: 1.5,
          borderRadius: [6, 6, 10, 10]
        },
        itemStyle: {
          color: isLow ? '#b56d00' : '#8cc3cf',
          borderRadius: fillPct >= 95 ? [5, 5, 8, 8] : [0, 0, 8, 8]
        },
        label: {
          show: true,
          position: hasValue ? 'inside' : 'insideBottom',
          fontFamily: 'JetBrains Mono, monospace',
          fontWeight: 600,
          fontSize: 12,
          color: hasValue ? '#0a271e' : '#5f6d72',
          formatter: hasValue ? Math.round(fillPct) + '% full' : 'Standby'
        },
        markLine: lowPct !== null ? {
          silent: true,
          symbol: 'none',
          lineStyle: { color: '#b56d00', type: 'dashed', width: 1.5 },
          label: {
            show: true,
            position: 'insideEndTop',
            formatter: 'Low',
            color: '#6b4100',
            fontSize: 10,
            fontFamily: 'Instrument Sans, sans-serif'
          },
          data: [{ yAxis: Math.round(lowPct) }]
        } : undefined
      }]
    };
  }

  function buildGasBulletOption(m) {
    var hasValue = m.value !== null && m.value !== undefined;
    var scaleMax = Number(m.scale.max) || 4095;
    var safeMax = m.max !== null && m.max !== undefined ? Number(m.max) : Math.round(scaleMax * 0.5);
    var val = hasValue ? Math.max(0, Math.min(scaleMax, Number(m.value))) : 0;
    var barColor = m.status === 'critical' ? '#b3262f' : (val > safeMax ? '#b56d00' : '#13804f');

    return {
      animationDurationUpdate: 400,
      tooltip: { show: false },
      grid: { top: 24, right: 12, bottom: 26, left: 12 },
      xAxis: {
        type: 'value',
        min: 0,
        max: scaleMax,
        splitNumber: 3,
        axisLine: { show: false },
        axisTick: { show: false },
        splitLine: { show: false },
        axisLabel: {
          color: '#5f6d72',
          fontSize: 10,
          fontFamily: 'JetBrains Mono, monospace',
          formatter: function (v) { return Math.round(v); }
        }
      },
      yAxis: { type: 'category', data: ['Gas'], show: false },
      series: [{
        type: 'bar',
        data: hasValue ? [Math.round(val)] : [],
        barWidth: 16,
        itemStyle: { color: barColor, borderRadius: [0, 4, 4, 0] },
        markArea: {
          silent: true,
          data: [
            [{ xAxis: 0, itemStyle: { color: 'rgba(19, 128, 79, 0.16)' } }, { xAxis: safeMax }],
            [{ xAxis: safeMax, itemStyle: { color: 'rgba(181, 109, 0, 0.18)' } }, { xAxis: scaleMax }]
          ]
        },
        markLine: {
          silent: true,
          symbol: 'none',
          lineStyle: { color: '#13804f', type: 'dashed', width: 1.5 },
          label: {
            show: true,
            position: 'start',
            formatter: 'Safe max',
            color: '#0c5434',
            fontSize: 10,
            fontFamily: 'Instrument Sans, sans-serif'
          },
          data: [{ xAxis: safeMax }]
        }
      }]
    };
  }

  function updateChart(m) {
    var chart = getChart(m.key);
    if (!chart) { return; }

    var option = null;
    if (m.key === 'temperature_c' || m.key === 'humidity_pct') {
      option = buildArcGaugeOption(m);
    } else if (m.key === 'soil_raw' || m.key === 'light_lux') {
      option = buildSparklineOption(m);
    } else if (m.key === 'water_distance_cm') {
      option = buildTankOption(m);
    } else if (m.key === 'gas_raw') {
      option = buildGasBulletOption(m);
    }

    if (option) {
      chart.setOption(option, { notMerge: false });
    }
  }

  function updateMetrics(metrics) {
    metrics.forEach(function (m) {
      var card = document.querySelector('[data-metric="' + m.key + '"]');
      if (!card) { return; }
      card.setAttribute('data-status', m.status);
      $('[data-v]', card).textContent = fmtValue(m);
      $('[data-u]', card).textContent = m.value === null ? '' : unitLabel(m);

      var chip = $('[data-chip]', card);
      if (chip) {
        chip.textContent = m.status_text;
        chip.className = 'chip ' + (
          m.status === 'ok' ? 'chip-ok' :
          (m.status === 'low' || m.status === 'high') ? 'chip-warn' :
          m.status === 'critical' ? 'chip-bad' : 'chip-mute'
        );
      }

      updateChart(m);
    });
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

    updateMetrics(d.metrics || []);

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

  function resizeAll() {
    Object.keys(charts).forEach(function (k) {
      if (charts[k]) { charts[k].resize(); }
    });
  }

  if (typeof window.ResizeObserver !== 'undefined') {
    var grid = $('.metric-grid');
    if (grid) {
      new window.ResizeObserver(resizeAll).observe(grid);
    }
  }
  window.addEventListener('resize', resizeAll);

  var initialRaw = root.getAttribute('data-initial-metrics');
  if (initialRaw) {
    try { updateMetrics(JSON.parse(initialRaw)); } catch (_) {}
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

  window.addEventListener('cora:telemetry', function () {
    poll();
  });
  window.addEventListener('cora:equipment-command', function () {
    poll();
  });

  poll();
  timer = setInterval(poll, 5000);
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { clearInterval(timer); } else { poll(); timer = setInterval(poll, 5000); }
  });
})();
