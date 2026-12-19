/* Live dashboard: polls the Dashboard API and updates Apache ECharts + DOM in place. */
(function () {
  'use strict';
  var root = document.getElementById('live');
  if (!root) { return; }

  var url = root.getAttribute('data-url');
  var unitF = root.getAttribute('data-temp-unit') === 'f';
  var timer = null;
  var charts = {};
  var sparkHistory = { soil_moisture: [], soil_raw: [], light_lux: [] };
  var MAX_SPARK_POINTS = 24;

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function toDisplayTemp(c) { return c === null || c === undefined ? null : (unitF ? c * 9 / 5 + 32 : c); }

  function fmtValue(m) {
    if (m.value === null || m.value === undefined) { return '–'; }
    var v = Number(m.value);
    if (m.key === 'temperature_c' && unitF) { v = v * 9 / 5 + 32; }
    if (m.key === 'light_lux') { return v >= 1000 ? (v / 1000).toFixed(1) + 'k' : String(Math.round(v)); }
    if (m.key === 'water_distance_cm' || m.key === 'temperature_c' || m.key === 'humidity_pct' || m.key === 'soil_moisture' || m.key === 'soil_raw' || m.key === 'gas_raw') { return v.toFixed(1); }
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
    var isPct = m.key === 'soil_moisture' || m.key === 'soil_raw';
    var yMin = isPct ? 0 : Math.max(0, Math.floor(dMin - pad));
    var yMax = isPct ? 100 : Math.ceil(dMax + pad);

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
          formatter: function (v) {
            if (isPct) { return Math.round(v) + '%'; }
            return v >= 1000 ? (v / 1000).toFixed(1) + 'k' : Math.round(v);
          }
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
    var scaleMax = Number(m.scale.max) || 100;
    var safeMax = m.max !== null && m.max !== undefined ? Math.min(scaleMax, Math.max(5, Number(m.max))) : 30;
    var alertMin = Math.max(safeMax + 5, 65);
    var val = hasValue ? Math.max(0, Math.min(scaleMax, Number(m.value))) : 0;
    var dotColor = (m.status === 'critical' || val >= alertMin) ? '#b3262f' : (val > safeMax ? '#b56d00' : '#13804f');

    return {
      animationDurationUpdate: 400,
      tooltip: { show: false },
      grid: { top: 24, right: 16, bottom: 26, left: 16 },
      xAxis: {
        type: 'value',
        min: 0,
        max: scaleMax,
        interval: 25,
        axisLine: { show: false },
        axisTick: { show: false },
        splitLine: { show: false },
        axisLabel: {
          color: '#5f6d72',
          fontSize: 10,
          fontFamily: 'JetBrains Mono, monospace',
          formatter: function (v) { return Math.round(v) + '%'; }
        }
      },
      yAxis: { type: 'category', data: ['Gas'], show: false },
      series: [
        {
          type: 'bar',
          data: hasValue ? [Math.max(val, 1.5)] : [],
          barWidth: 14,
          z: 2,
          itemStyle: { color: dotColor, borderRadius: [4, 4, 4, 4], opacity: 0.85 },
          markArea: {
            silent: true,
            data: [
              [{ xAxis: 0, itemStyle: { color: 'rgba(19, 128, 79, 0.16)' } }, { xAxis: safeMax }],
              [{ xAxis: safeMax, itemStyle: { color: 'rgba(181, 109, 0, 0.18)' } }, { xAxis: alertMin }],
              [{ xAxis: alertMin, itemStyle: { color: 'rgba(179, 38, 47, 0.16)' } }, { xAxis: scaleMax }]
            ]
          },
          markLine: {
            silent: true,
            symbol: 'none',
            lineStyle: { color: '#13804f', type: 'dashed', width: 1.5 },
            label: {
              show: true,
              position: 'end',
              distance: 4,
              formatter: 'Safe max',
              color: '#0c5434',
              fontSize: 10,
              fontFamily: 'Instrument Sans, sans-serif'
            },
            data: [{ xAxis: safeMax }]
          }
        },
        {
          type: 'scatter',
          data: hasValue ? [[val, 'Gas']] : [],
          symbolSize: 12,
          z: 4,
          itemStyle: {
            color: dotColor,
            borderColor: '#ffffff',
            borderWidth: 2,
            shadowBlur: 4,
            shadowColor: 'rgba(15, 23, 42, 0.25)'
          }
        }
      ]
    };
  }

  function updateChart(m) {
    var chart = getChart(m.key);
    if (!chart) { return; }

    var option = null;
    if (m.key === 'temperature_c' || m.key === 'humidity_pct') {
      option = buildArcGaugeOption(m);
    } else if (m.key === 'soil_moisture' || m.key === 'soil_raw' || m.key === 'light_lux') {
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
      var vEl = $('[data-v]', card);
      var uEl = $('[data-u]', card);
      if (vEl) { vEl.textContent = fmtValue(m); }
      if (uEl) { uEl.textContent = m.value === null ? '' : unitLabel(m); }

      var chip = $('[data-chip]', card);
      if (chip) {
        chip.textContent = m.status_text;
        chip.className = 'chip ' + (
          m.status === 'ok' ? 'chip-ok' :
          (m.status === 'low' || m.status === 'high') ? 'chip-warn' :
          m.status === 'critical' ? 'chip-bad' : 'chip-mute'
        );
      }

      try { updateChart(m); } catch (_) {}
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

    var canSend = !!(dev.exists && dev.online && !dev.emergency_locked);
    lastCanSend = canSend;
    updateSafetyPanel(dev);

    (d.equipment || []).forEach(function (e) {
      var el = document.querySelector('[data-equip="' + e.key + '"]');
      if (!el) { return; }

      if (e.key === 'water_pump') {
        lastPumpPending = !!e.pending;
        if (e.lock_until) {
          pumpLockUntilMs = Date.parse(e.lock_until) || 0;
        } else if (e.lock_remaining_sec > 0) {
          pumpLockUntilMs = Date.now() + (Number(e.lock_remaining_sec) * 1000);
        } else {
          pumpLockUntilMs = 0;
        }
      }
      
      var lamp = $('[data-lamp]', el);
      if (lamp) { lamp.classList.toggle('on', !!e.is_on); }
      
      var stateChip = $('[data-state-chip]', el);
      if (stateChip) {
        stateChip.classList.toggle('chip-ok', !!e.is_on);
        stateChip.classList.toggle('chip-mute', !e.is_on);
      }
      
      var st = $('[data-state]', el);
      if (st) { st.textContent = e.state; }
      
      var pend = $('[data-pending]', el);
      if (pend) {
        if (pend.hasAttribute('data-sync-pill')) {
          pend.hidden = false;
          pend.classList.toggle('chip-warn', !!e.pending);
          pend.classList.toggle('chip-ok', !e.pending);
          pend.textContent = e.pending ? 'Pending ESP32 Sync...' : 'Done';
        } else {
          pend.hidden = !e.pending;
        }
      }

      var btn = $('[data-actuator-button]', el);
      if (btn) {
        var pumpLocked = (e.key === 'water_pump') && (pumpLockUntilMs > Date.now());
        btn.disabled = !canSend || !!e.pending || pumpLocked;
        if (!e.pending) {
          btn.checked = !!e.is_on;
        }
      }
      
      var changed = $('[data-changed]', el);
      if (changed && e.changed_at) {
        var date = new Date(e.changed_at);
        changed.textContent = date.toLocaleTimeString('en-GB', { hour12: false, timeZone: 'Asia/Manila' });
      }
      var src = $('[data-source]', el);
      if (src) {
        src.textContent = e.source === 'auto' ? 'Auto rule' : 'Manual';
      }
    });

    renderPumpCooldown();
    var pendingCount = (d.equipment || []).filter(function(e) { return e.pending; }).length;
    var pcEl = $('[data-pending-count]');
    if (pcEl) { pcEl.textContent = pendingCount; }
    var pwEl = $('[data-pending-word]');
    if (pwEl) { pwEl.textContent = pendingCount === 1 ? 'COMMAND' : 'COMMANDS'; }

    renderActivityTables(d.events, d.commands);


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

  function makeTd(text, cls) {
    var td = document.createElement('td');
    if (cls) { td.className = cls; }
    td.textContent = text;
    return td;
  }

  function renderActivityTables(events, commands) {
    var eventsBody = $('[data-events-body]');
    if (eventsBody && Array.isArray(events)) {
      eventsBody.textContent = '';
      if (!events.length) {
        var emptyTr = document.createElement('tr');
        var emptyTd = makeTd('No state changes recorded yet.', 'muted');
        emptyTd.colSpan = 4;
        emptyTr.appendChild(emptyTd);
        eventsBody.appendChild(emptyTr);
      } else {
        events.forEach(function (ev) {
          var tr = document.createElement('tr');
          tr.appendChild(makeTd(ev.label));
          tr.appendChild(makeTd(ev.time, 'equip-td-mono'));
          var stateTd = document.createElement('td');
          var chip = document.createElement('span');
          chip.className = 'chip equip-state-pill ' + (ev.is_on ? 'chip-ok' : 'chip-mute');
          var lamp = document.createElement('span');
          lamp.className = 'lamp' + (ev.is_on ? ' on' : '');
          chip.appendChild(lamp);
          chip.appendChild(document.createTextNode(ev.state));
          stateTd.appendChild(chip);
          tr.appendChild(stateTd);
          tr.appendChild(makeTd(ev.source, 'equip-td-nowrap'));
          eventsBody.appendChild(tr);
        });
      }
    }

    var commandsBody = $('[data-commands-body]');
    if (commandsBody && Array.isArray(commands)) {
      commandsBody.textContent = '';
      if (!commands.length) {
        var emptyCmdTr = document.createElement('tr');
        var emptyCmdTd = makeTd('No commands sent yet.', 'muted');
        emptyCmdTd.colSpan = 4;
        emptyCmdTr.appendChild(emptyCmdTd);
        commandsBody.appendChild(emptyCmdTr);
      } else {
        commands.forEach(function (c) {
          var tr = document.createElement('tr');
          tr.appendChild(makeTd(c.label));
          tr.appendChild(makeTd(c.time, 'equip-td-mono'));
          tr.appendChild(makeTd(c.action));
          var statusTd = document.createElement('td');
          var chip = document.createElement('span');
          var chipCls = (c.status === 'applied' || c.status === 'completed')
            ? 'chip-ok'
            : (c.status === 'delivered'
              ? 'chip-delivered'
              : ((c.status === 'cancelled' || c.status === 'expired' || c.status === 'rejected') ? 'chip-mute' : 'chip-warn'));
          chip.className = 'chip equip-pill-nodot ' + chipCls;
          chip.textContent = c.status_label;
          statusTd.appendChild(chip);
          tr.appendChild(statusTd);
          commandsBody.appendChild(tr);
        });
      }
    }
  }

  root.addEventListener('change', function (e) {
    var btn = e.target;
    if (!btn || !btn.matches('input[type="checkbox"][data-actuator-button]')) { return; }
    var form = btn.closest('[data-actuator-form]');
    var card = btn.closest('[data-equip]');
    if (!form) { return; }

    var on = btn.checked ? '1' : '0';
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.content : '';

    btn.disabled = true;
    var pend = card ? $('[data-sync-pill]', card) : null;
    if (pend) {
      pend.hidden = false;
      pend.classList.remove('chip-ok');
      pend.classList.add('chip-warn');
      pend.textContent = 'Pending ESP32 Sync...';
    }
    var pcEl = $('[data-pending-count]');
    if (pcEl) {
      var nextCount = (parseInt(pcEl.textContent, 10) || 0) + 1;
      pcEl.textContent = nextCount;
      var pwEl = $('[data-pending-word]');
      if (pwEl) { pwEl.textContent = nextCount === 1 ? 'COMMAND' : 'COMMANDS'; }
    }

    fetch(form.action, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      credentials: 'same-origin',
      body: 'on=' + encodeURIComponent(on) + '&_token=' + encodeURIComponent(token)
    })
      .then(function (r) {
        if (!r.ok) { throw new Error(String(r.status)); }
        return r.json();
      })
      .then(function (data) {
        if (!data || !data.ok) { throw new Error('rejected'); }
        if (data.snapshot) {
          render(data.snapshot);
        } else {
          poll();
        }
      })
      .catch(function () {
        btn.checked = !btn.checked;
        btn.disabled = false;
        poll();
      });
  });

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

  var lastCanSend = false;
  var lastPumpPending = false;
  var pumpLockUntilMs = 0;

  function formatMmSs(totalSec) {
    var s = Math.max(0, Math.floor(totalSec));
    var mm = String(Math.floor(s / 60)).padStart(2, '0');
    var ss = String(s % 60).padStart(2, '0');
    return mm + ':' + ss;
  }

  function renderPumpCooldown() {
    var card = document.querySelector('[data-equip="water_pump"]');
    if (!card) { return; }
    var badge = $('[data-pump-cooldown]', card);
    var label = $('[data-pump-cooldown-text]', card);
    var btn = $('[data-actuator-button]', card);
    var rem = pumpLockUntilMs > 0 ? Math.max(0, Math.ceil((pumpLockUntilMs - Date.now()) / 1000)) : 0;

    if (badge && label) {
      if (rem > 0) {
        badge.hidden = false;
        label.textContent = 'Locked \u00B7 ' + formatMmSs(rem);
      } else {
        badge.hidden = true;
      }
    }
    if (btn) {
      btn.disabled = !lastCanSend || lastPumpPending || rem > 0;
    }
  }

  function showToast(message, variant) {
    var region = document.getElementById('cora-toast-region');
    if (!region || !message) { return; }
    var toast = document.createElement('div');
    toast.className = 'cora-toast' + (variant === 'error' ? ' is-error' : (variant === 'danger' ? ' is-danger' : ' is-ok'));
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    region.appendChild(toast);
    setTimeout(function () {
      toast.classList.add('is-leaving');
      setTimeout(function () { toast.remove(); }, 250);
    }, 4000);
  }

  function updateSafetyPanel(dev) {
    var panel = document.getElementById('safety-panel');
    if (!panel || !dev) { return; }
    var locked = !!dev.emergency_locked;
    var ready = !!(dev.exists && dev.online);

    panel.setAttribute('data-device-exists', dev.exists ? '1' : '0');
    panel.setAttribute('data-device-online', dev.online ? '1' : '0');
    panel.setAttribute('data-emergency-locked', locked ? '1' : '0');
    panel.classList.toggle('is-engaged', locked);

    var pill = $('[data-safety-pill]', panel);
    var pillText = $('[data-safety-pill-text]', panel);
    if (pill) {
      pill.classList.toggle('is-engaged', locked);
      pill.classList.toggle('is-armed', !locked);
    }
    if (pillText) {
      pillText.textContent = locked ? 'Engaged \u00B7 Locked' : 'Ready \u00B7 Armed';
    }

    var desc = $('[data-safety-desc]', panel);
    if (desc) {
      desc.classList.toggle('is-locked-msg', locked);
      desc.textContent = locked
        ? 'All five actuators are locked off and normal automation is halted until unlocked.'
        : 'Immediately halts all five actuators. Only an Owner/Admin can unlock equipment after an emergency stop.';
    }

    var stopForm = $('[data-emergency-stop-form]', panel);
    var releaseForm = $('[data-emergency-release-form]', panel);
    var adminNote = $('[data-safety-admin-note]', panel);
    var stopBtn = $('[data-estop-trigger]', panel);
    var releaseBtn = $('[data-release-trigger]', panel);

    if (stopForm) { stopForm.hidden = locked; }
    if (releaseForm) { releaseForm.hidden = !locked; }
    if (adminNote) { adminNote.hidden = !locked; }
    if (stopBtn) { stopBtn.disabled = !ready; }
    if (releaseBtn) { releaseBtn.disabled = !ready; }
  }

  function setupEmergencyModals() {
    var dialog = document.getElementById('cora-estop-dialog');
    var pendingStopForm = null;

    function populateStopModal() {
      var panel = document.getElementById('safety-panel');
      var online = panel && panel.getAttribute('data-device-online') === '1' && panel.getAttribute('data-device-exists') === '1';
      var connEl = document.getElementById('cora-estop-conn');
      if (connEl) {
        connEl.className = 'cora-modal-conn ' + (online ? 'is-online' : 'is-offline');
        connEl.textContent = online ? 'Online \u00B7 Communicating' : 'Offline \u00B7 Not reachable';
      }

      var listEl = document.getElementById('cora-estop-actuators');
      if (listEl) {
        listEl.textContent = '';
        var running = [];
        document.querySelectorAll('.equip-card[data-equip]').forEach(function (card) {
          var lamp = $('[data-lamp]', card);
          var btn = $('[data-actuator-button]', card);
          var isRunning = (lamp && lamp.classList.contains('on')) || (btn && btn.checked);
          if (isRunning) {
            var title = $('[class="equip-card-title"]', card);
            running.push(title ? title.textContent.trim() : card.getAttribute('data-equip'));
          }
        });

        if (running.length === 0) {
          var emptyLi = document.createElement('li');
          emptyLi.className = 'cora-modal-empty';
          emptyLi.textContent = 'No actuators currently running (all 5 are off; automation will still lock).';
          listEl.appendChild(emptyLi);
        } else {
          running.forEach(function (name) {
            var li = document.createElement('li');
            li.textContent = name;
            listEl.appendChild(li);
          });
        }
      }
    }

    function submitAjaxForm(form, triggerBtn, busyLabel, idleLabel, variant) {
      var tokenMeta = document.querySelector('meta[name="csrf-token"]');
      var token = tokenMeta ? tokenMeta.content : '';
      var span = triggerBtn ? triggerBtn.querySelector('span') : null;

      if (triggerBtn) { triggerBtn.disabled = true; }
      if (span && busyLabel) { span.textContent = busyLabel; }

      return fetch(form.action, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json'
        },
        credentials: 'same-origin'
      })
        .then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (data) {
            if (!r.ok || data.error) {
              throw new Error(data.error || ('Request failed (' + r.status + ')'));
            }
            return data;
          });
        })
        .then(function (data) {
          showToast(data.message || 'Command sent.', variant || 'ok');
          poll();
        })
        .catch(function (err) {
          showToast(err.message || 'Unable to send command.', 'error');
          poll();
        })
        .finally(function () {
          if (triggerBtn) { triggerBtn.disabled = false; }
          if (span && idleLabel) { span.textContent = idleLabel; }
        });
    }

    document.addEventListener('submit', function (e) {
      var stopForm = e.target && e.target.matches('[data-emergency-stop-form]') ? e.target : null;
      if (stopForm) {
        e.preventDefault();
        pendingStopForm = stopForm;
        populateStopModal();
        if (dialog && typeof dialog.showModal === 'function') {
          dialog.showModal();
        } else {
          submitAjaxForm(stopForm, $('[data-estop-trigger]', stopForm), 'Stopping...', 'Stop Everything', 'danger');
        }
        return;
      }

      var releaseForm = e.target && e.target.matches('[data-emergency-release-form]') ? e.target : null;
      if (releaseForm) {
        e.preventDefault();
        submitAjaxForm(releaseForm, $('[data-release-trigger]', releaseForm), 'Unlocking...', 'Unlock Equipment', 'ok');
      }
    });

    if (dialog) {
      var cancelBtn = dialog.querySelector('[data-estop-cancel]');
      var confirmBtn = dialog.querySelector('[data-estop-confirm]');
      if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
          dialog.close();
          pendingStopForm = null;
        });
      }
      if (confirmBtn) {
        confirmBtn.addEventListener('click', function () {
          if (!pendingStopForm) { dialog.close(); return; }
          var form = pendingStopForm;
          pendingStopForm = null;
          confirmBtn.disabled = true;
          confirmBtn.textContent = 'Stopping...';
          submitAjaxForm(form, $('[data-estop-trigger]', form), 'Stopping...', 'Stop Everything', 'danger')
            .finally(function () {
              confirmBtn.disabled = false;
              confirmBtn.textContent = 'Confirm Emergency Stop';
              if (dialog.open) { dialog.close(); }
            });
        });
      }
    }
  }

  setupEmergencyModals();
  setInterval(renderPumpCooldown, 1000);

  var isPolling = false;
  var lastPollAt = 0;
  var wsConnected = false;

  function isEchoConnected() {
    try {
      var conn = window.Echo && window.Echo.connector && window.Echo.connector.pusher && window.Echo.connector.pusher.connection;
      if (conn && conn.state === 'connected') {
        return true;
      }
    } catch (_) {}
    return wsConnected;
  }

  function currentPollIntervalMs() {
    return isEchoConnected() ? 9000 : 3000;
  }

  function restartPollTimer() {
    if (timer) { clearInterval(timer); }
    if (!document.hidden) {
      timer = setInterval(poll, currentPollIntervalMs());
    }
  }

  function poll() {
    if (isPolling) { return; }
    isPolling = true;
    lastPollAt = Date.now();
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var abortTimer = ctrl ? setTimeout(function () { ctrl.abort(); }, 6000) : null;

    fetch(url, {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',
      signal: ctrl ? ctrl.signal : undefined
    })
      .then(function (r) { if (!r.ok) { throw new Error(String(r.status)); } return r.json(); })
      .then(render)
      .catch(function () {
        var bar = $('#conn');
        if (bar) { bar.className = 'banner banner-offline'; bar.textContent = 'Cannot reach the website right now. Retrying.'; }
      })
      .finally(function () {
        if (abortTimer) { clearTimeout(abortTimer); }
        isPolling = false;
      });
  }

  window.addEventListener('cora:telemetry', function (e) {
    if (!wsConnected) {
      wsConnected = true;
      restartPollTimer();
    }
    var detail = (e && e.detail) ? e.detail : null;
    var needsImmediateSync = false;
    if (detail) {
      var lockSec = Number(detail.pump_lock_remaining_sec || 0);
      if (lockSec > 0) {
        pumpLockUntilMs = Date.now() + (lockSec * 1000);
        renderPumpCooldown();
        needsImmediateSync = true;
      } else if (detail.pump_lock_remaining_sec === 0 && pumpLockUntilMs > 0) {
        pumpLockUntilMs = 0;
        renderPumpCooldown();
      }
      if (detail.actuators && (detail.actuators.water_pump === false || detail.actuators.pump === false)) {
        var pumpCard = document.querySelector('[data-equip="water_pump"]');
        var pumpBtn = pumpCard ? $('[data-actuator-button]', pumpCard) : null;
        if (pumpBtn && pumpBtn.checked) {
          needsImmediateSync = true;
        }
      }
    }
    if (needsImmediateSync || (Date.now() - lastPollAt >= 8000)) {
      poll();
    }
  });
  window.addEventListener('cora:equipment-command', function () {
    poll();
  });

  try {
    var echoConn = window.Echo && window.Echo.connector && window.Echo.connector.pusher && window.Echo.connector.pusher.connection;
    if (echoConn && typeof echoConn.bind === 'function') {
      wsConnected = echoConn.state === 'connected';
      echoConn.bind('state_change', function (states) {
        wsConnected = !!(states && states.current === 'connected');
        restartPollTimer();
      });
    }
  } catch (_) {}

  poll();
  restartPollTimer();
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      clearInterval(timer);
    } else {
      poll();
      restartPollTimer();
    }
  });
})();
