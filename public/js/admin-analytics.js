/* Site analytics: interactive Apache ECharts visualizations (strict CSP, zero inline styles). */
(function () {
  'use strict';
  if (typeof window.echarts === 'undefined') { return; }

  var instances = [];

  function parseJsonAttr(el, attr) {
    var raw = el.getAttribute(attr);
    if (!raw) { return null; }
    try { return JSON.parse(raw); } catch (_) { return null; }
  }

  function initChart(el, option) {
    var chart = window.echarts.init(el, null, { renderer: 'canvas' });
    chart.setOption(option);
    instances.push(chart);
    return chart;
  }

  var tooltipStyle = {
    renderMode: 'richText',
    backgroundColor: '#0a271e',
    borderColor: '#134232',
    borderWidth: 1,
    textStyle: {
      color: '#f6f5f1',
      fontFamily: 'Instrument Sans, sans-serif',
      fontSize: 12
    }
  };

  // 1. Last 14 days: Dual-Axis Combo Chart (Views bar + Visitors line)
  var trendEl = document.querySelector('[data-analytics-trend]');
  if (trendEl) {
    var series = parseJsonAttr(trendEl, 'data-analytics-trend') || [];
    initChart(trendEl, {
      tooltip: Object.assign({}, tooltipStyle, {
        trigger: 'axis',
        axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(19, 66, 50, 0.06)' } },
        formatter: function (params) {
          if (!params || !params.length) { return ''; }
          var lines = [params[0].axisValueLabel];
          params.forEach(function (p) {
            lines.push(p.seriesName + ': ' + Number(p.value).toLocaleString());
          });
          return lines.join('\n');
        }
      }),
      legend: {
        top: 0,
        left: 0,
        itemWidth: 12,
        itemHeight: 12,
        textStyle: { color: '#4b5a60', fontFamily: 'Instrument Sans, sans-serif', fontSize: 12 }
      },
      grid: { top: 54, right: 44, bottom: 28, left: 44 },
      xAxis: {
        type: 'category',
        data: series.map(function (d) { return d.label; }),
        axisLine: { lineStyle: { color: '#e2dfd5' } },
        axisTick: { show: false },
        axisLabel: {
          color: '#5f6d72',
          fontFamily: 'JetBrains Mono, monospace',
          fontSize: 11,
          interval: 1
        }
      },
      yAxis: [
        {
          type: 'value',
          name: 'Views',
          minInterval: 1,
          nameTextStyle: { color: '#5f6d72', fontSize: 11, align: 'left' },
          splitLine: { lineStyle: { color: '#e2dfd5', type: 'dashed' } },
          axisLabel: { color: '#5f6d72', fontFamily: 'JetBrains Mono, monospace', fontSize: 11 }
        },
        {
          type: 'value',
          name: 'Visitors',
          minInterval: 1,
          nameTextStyle: { color: '#5f6d72', fontSize: 11, align: 'right' },
          splitLine: { show: false },
          axisLabel: { color: '#5f6d72', fontFamily: 'JetBrains Mono, monospace', fontSize: 11 }
        }
      ],
      series: [
        {
          name: 'Page views',
          type: 'bar',
          yAxisIndex: 0,
          barMaxWidth: 26,
          data: series.map(function (d) { return Number(d.views); }),
          itemStyle: { color: '#1c7a50', borderRadius: [4, 4, 0, 0] }
        },
        {
          name: 'Visitors',
          type: 'line',
          yAxisIndex: 1,
          smooth: 0.35,
          symbol: 'circle',
          symbolSize: 7,
          data: series.map(function (d) { return Number(d.visitors); }),
          lineStyle: { width: 2.5, color: '#0a271e' },
          itemStyle: { color: '#c5e06e', borderColor: '#0a271e', borderWidth: 2 }
        }
      ]
    });
  }

  // 2. Most visited pages (30 days): Horizontal Bar Chart with avg. time
  var pagesEl = document.querySelector('[data-analytics-pages]');
  if (pagesEl) {
    var pages = parseJsonAttr(pagesEl, 'data-analytics-pages') || [];
    initChart(pagesEl, {
      tooltip: Object.assign({}, tooltipStyle, {
        trigger: 'axis',
        axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(19, 66, 50, 0.06)' } },
        formatter: function (params) {
          if (!params || !params.length) { return ''; }
          var item = pages[params[0].dataIndex];
          if (!item) { return ''; }
          return item.path + '\nViews: ' + item.views.toLocaleString() + '\nAvg. time: ' + item.avg_label;
        }
      }),
      grid: { top: 8, right: 92, bottom: 20, left: 8, containLabel: true },
      xAxis: {
        type: 'value',
        minInterval: 1,
        splitLine: { lineStyle: { color: '#e2dfd5', type: 'dashed' } },
        axisLabel: { color: '#5f6d72', fontFamily: 'JetBrains Mono, monospace', fontSize: 11 }
      },
      yAxis: {
        type: 'category',
        inverse: true,
        data: pages.map(function (p) { return p.path; }),
        axisLine: { lineStyle: { color: '#e2dfd5' } },
        axisTick: { show: false },
        axisLabel: {
          color: '#172328',
          fontFamily: 'JetBrains Mono, monospace',
          fontSize: 11,
          width: 145,
          overflow: 'truncate'
        }
      },
      series: [{
        type: 'bar',
        barMaxWidth: 20,
        data: pages.map(function (p) { return p.views; }),
        itemStyle: { color: '#1c7a50', borderRadius: [0, 4, 4, 0] },
        label: {
          show: true,
          position: 'right',
          color: '#4b5a60',
          fontFamily: 'JetBrains Mono, monospace',
          fontSize: 11,
          formatter: function (p) {
            var item = pages[p.dataIndex];
            return item ? item.views + ' · ' + item.avg_label : String(p.value);
          }
        }
      }]
    });
  }

  // 3. Devices (30 days): Donut Chart with centered total
  var devicesEl = document.querySelector('[data-analytics-devices]');
  if (devicesEl) {
    var devices = parseJsonAttr(devicesEl, 'data-analytics-devices') || [];
    var totalViews = devices.reduce(function (sum, d) { return sum + Number(d.value); }, 0);
    initChart(devicesEl, {
      color: ['#134232', '#1c7a50', '#8cc3cf', '#c5e06e', '#5f6d72'],
      tooltip: Object.assign({}, tooltipStyle, {
        trigger: 'item',
        formatter: '{b}: {c} ({d}%)'
      }),
      title: {
        text: totalViews.toLocaleString(),
        subtext: 'total views',
        left: 'center',
        top: '39%',
        itemGap: 2,
        textStyle: {
          fontFamily: 'JetBrains Mono, monospace',
          fontSize: 22,
          fontWeight: 600,
          color: '#172328'
        },
        subtextStyle: {
          fontFamily: 'Instrument Sans, sans-serif',
          fontSize: 12,
          color: '#4b5a60'
        }
      },
      series: [{
        type: 'pie',
        radius: ['54%', '80%'],
        center: ['50%', '50%'],
        avoidLabelOverlap: true,
        itemStyle: { borderColor: '#ffffff', borderWidth: 2, borderRadius: 4 },
        label: { show: false },
        data: devices
      }]
    });
  }

  function resizeAll() {
    instances.forEach(function (c) { c.resize(); });
  }
  window.addEventListener('resize', resizeAll);
  if (typeof window.ResizeObserver !== 'undefined') {
    var main = document.getElementById('main');
    if (main) { new window.ResizeObserver(resizeAll).observe(main); }
  }
})();
