/* Student Portal - tiny dependency-free SVG chart library
   Usage: <div class="chart" data-chart="bar|hbar|line|doughnut" data-labels='[..]' data-values='[..]'></div> */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var PALETTE = ['#2563eb', '#16a34a', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d'];

  function css(name, fallback) { var v = getComputedStyle(document.body).getPropertyValue(name).trim(); return v || fallback; }
  function el(tag, attrs, parent) { var n = document.createElementNS(NS, tag); for (var k in attrs) n.setAttribute(k, attrs[k]); if (parent) parent.appendChild(n); return n; }
  function J(node, name, def) { var a = node.getAttribute('data-' + name); if (a === null) return def; try { return JSON.parse(a); } catch (e) { return a; } }
  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;'); }
  /* round the axis maximum up so that 4 equal grid steps give "nice" tick values */
  function nice(max) {
    if (max <= 0) return 4;
    var raw = max / 4, p = Math.pow(10, Math.floor(Math.log10(raw))), n = raw / p, steps = [1, 2, 3, 4, 5, 6, 8, 10], s = 10;
    for (var i = 0; i < steps.length; i++) { if (n <= steps[i] + 1e-9) { s = steps[i]; break; } }
    return s * p * 4;
  }
  function tick(v) { return String(Number(v.toFixed(1))); }

  function tip(host) { var t = host.querySelector('.chart-tip'); if (!t) { t = document.createElement('div'); t.className = 'chart-tip'; host.appendChild(t); } return t; }
  function hover(host, node, text) {
    var t = tip(host);
    node.addEventListener('mousemove', function (e) { var r = host.getBoundingClientRect(); t.textContent = text; t.style.left = (e.clientX - r.left) + 'px'; t.style.top = (e.clientY - r.top) + 'px'; t.style.opacity = 1; });
    node.addEventListener('mouseleave', function () { t.style.opacity = 0; });
  }
  function series(host) {
    var s = J(host, 'series', null), labels = J(host, 'labels', []);
    if (!s) { s = [{ name: '', values: J(host, 'values', []), color: J(host, 'color', null) }]; }
    return { s: s, labels: labels };
  }

  function bar(host, horizontal) {
    var d = series(host), labels = d.labels, S = d.s, suffix = J(host, 'suffix', '');
    var colors = J(host, 'colors', null), W = Math.max(260, host.clientWidth || 640), n = labels.length;
    var max = J(host, 'max', null); if (max === null) { max = 0; S.forEach(function (x) { x.values.forEach(function (v) { if (v > max) max = v; }); }); max = nice(max * 1.05); }
    if (!n) { host.innerHTML = '<p class="text-muted text-center">No data to display yet.</p>'; return; }
    var primary = css('--primary', '#2563eb');
    if (horizontal) {
      var rowH = 34, H = n * rowH + 20, L = W < 420 ? 84 : 130, maxc = Math.floor((L - 12) / 6.2), svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H }, host);
      for (var g = 0; g <= 4; g++) { var gx = L + (W - L - 50) * g / 4; el('line', { x1: gx, x2: gx, y1: 4, y2: H - 14, stroke: '#e8edf6' }, svg); var tx = el('text', { x: gx, y: H - 1, 'text-anchor': 'middle' }, svg); tx.textContent = tick(max * g / 4) + suffix; }
      labels.forEach(function (lb, i) {
        var y = 6 + i * rowH, v = S[0].values[i] || 0, w = (W - L - 50) * v / max;
        var t = el('text', { x: L - 10, y: y + 15, 'text-anchor': 'end' }, svg); t.textContent = lb.length > maxc ? lb.slice(0, maxc - 1) + '…' : lb;
        var r = el('rect', { x: L, y: y + 3, width: Math.max(w, 2), height: 18, rx: 5, fill: colors ? colors[i % colors.length] : (S[0].color || primary), 'class': 'bar-rect' }, svg); hover(host, r, lb + ': ' + v + suffix);
        var vt = el('text', { x: L + w + 6, y: y + 16, 'font-weight': 700 }, svg); vt.textContent = v + suffix; vt.style.fill = '#334155';
      });
      return;
    }
    var H = 260, L = 40, B = 38, T = 10, svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H }, host);
    for (var g = 0; g <= 4; g++) {
      var y = T + (H - B - T) * (1 - g / 4); el('line', { x1: L, x2: W, y1: y, y2: y, stroke: '#e8edf6' }, svg);
      var t = el('text', { x: L - 8, y: y + 4, 'text-anchor': 'end' }, svg); t.textContent = tick(max * g / 4) + (suffix === '%' ? '' : suffix);
    }
    var slot = (W - L) / n, groupW = Math.min(slot * 0.7, 56 * S.length), bw = groupW / S.length - 3;
    labels.forEach(function (lb, i) {
      var cx = L + slot * i + slot / 2;
      S.forEach(function (ser, si) {
        var v = ser.values[i] || 0, h = (H - B - T) * Math.min(v, max) / max, x = cx - groupW / 2 + si * (bw + 3);
        var col = ser.color || (colors ? colors[i % colors.length] : (S.length > 1 ? PALETTE[si] : primary));
        var r = el('rect', { x: x, y: H - B - h, width: bw, height: Math.max(h, 1), rx: 5, fill: col, 'class': 'bar-rect' }, svg);
        hover(host, r, (ser.name ? ser.name + ' · ' : '') + lb + ': ' + v + suffix);
        if (S.length === 1 && n <= 12) { var vt = el('text', { x: x + bw / 2, y: H - B - h - 6, 'text-anchor': 'middle', 'font-weight': 700 }, svg); vt.textContent = v; vt.style.fill = '#334155'; }
      });
      var lt = el('text', { x: cx, y: H - 16, 'text-anchor': 'middle' }, svg); var mc = Math.max(4, Math.floor(slot / 6.5)); lt.textContent = lb.length > mc ? lb.slice(0, mc - 1) + '…' : lb;
    });
    if (S.length > 1) legend(host, S.map(function (s, i) { return [s.name, s.color || PALETTE[i]]; }));
  }

  function line(host) {
    var d = series(host), labels = d.labels, S = d.s, suffix = J(host, 'suffix', ''), n = labels.length;
    if (!n) { host.innerHTML = '<p class="text-muted text-center">No data to display yet.</p>'; return; }
    var max = J(host, 'max', null); if (max === null) { max = 0; S.forEach(function (x) { x.values.forEach(function (v) { if (v > max) max = v; }); }); max = nice(max * 1.05); }
    var W = Math.max(260, host.clientWidth || 640), H = 260, L = 40, B = 38, T = 14, R = 20, svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H }, host), primary = css('--primary', '#2563eb');
    for (var g = 0; g <= 4; g++) { var y = T + (H - B - T) * (1 - g / 4); el('line', { x1: L, x2: W - R, y1: y, y2: y, stroke: '#e8edf6' }, svg); var t = el('text', { x: L - 8, y: y + 4, 'text-anchor': 'end' }, svg); t.textContent = tick(max * g / 4); }
    var step = n > 1 ? (W - L - R) / (n - 1) : 0;
    S.forEach(function (ser, si) {
      var col = ser.color || (S.length > 1 ? PALETTE[si] : primary), pts = ser.values.map(function (v, i) { return [n > 1 ? L + step * i : (W + L) / 2, T + (H - B - T) * (1 - Math.min(v, max) / max)]; });
      var path = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
      if (S.length === 1 && pts.length > 1) el('path', { d: path + ' L' + pts[pts.length - 1][0] + ' ' + (H - B) + ' L' + pts[0][0] + ' ' + (H - B) + ' Z', fill: col, opacity: .12 }, svg);
      el('path', { d: path, fill: 'none', stroke: col, 'stroke-width': 3, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, svg);
      pts.forEach(function (p, i) { var c = el('circle', { cx: p[0], cy: p[1], r: 5, fill: '#fff', stroke: col, 'stroke-width': 3, 'class': 'bar-rect' }, svg); hover(host, c, (ser.name ? ser.name + ' · ' : '') + labels[i] + ': ' + ser.values[i] + suffix); });
    });
    labels.forEach(function (lb, i) { var x = n > 1 ? L + step * i : (W + L) / 2; var t = el('text', { x: x, y: H - 16, 'text-anchor': 'middle' }, svg); var mc = Math.max(4, Math.floor((W - L - R) / Math.max(1, n) / 6.5)); t.textContent = lb.length > mc ? lb.slice(0, mc - 1) + '…' : lb; });
    if (S.length > 1) legend(host, S.map(function (s, i) { return [s.name, s.color || PALETTE[i]]; }));
  }

  function doughnut(host) {
    var labels = J(host, 'labels', []), vals = J(host, 'values', []), colors = J(host, 'colors', PALETTE), total = vals.reduce(function (a, b) { return a + b; }, 0);
    var size = 220, r = 82, sw = 30, c = size / 2, svg = el('svg', { viewBox: '0 0 ' + size + ' ' + size, style: 'max-width:230px;margin:0 auto' }, host);
    if (!total) { host.innerHTML = '<p class="text-muted text-center">No data to display yet.</p>'; return; }
    var circ = 2 * Math.PI * r, off = 0;
    el('circle', { cx: c, cy: c, r: r, fill: 'none', stroke: '#eef1f7', 'stroke-width': sw }, svg);
    vals.forEach(function (v, i) {
      if (!v) return; var len = circ * v / total;
      var s = el('circle', { cx: c, cy: c, r: r, fill: 'none', stroke: colors[i % colors.length], 'stroke-width': sw, 'stroke-dasharray': len + ' ' + (circ - len), 'stroke-dashoffset': -off, transform: 'rotate(-90 ' + c + ' ' + c + ')', 'class': 'bar-rect' }, svg);
      hover(host, s, labels[i] + ': ' + v + ' (' + Math.round(v * 100 / total) + '%)'); off += len;
    });
    var center = J(host, 'center', null), cl = J(host, 'centerlabel', '');
    var t1 = el('text', { x: c, y: c + (cl ? 4 : 9), 'text-anchor': 'middle', 'font-size': 30, 'font-weight': 800 }, svg); t1.style.fill = '#0f172a'; t1.style.fontSize = '30px'; t1.textContent = center !== null ? center : total;
    if (cl) { var t2 = el('text', { x: c, y: c + 24, 'text-anchor': 'middle' }, svg); t2.textContent = cl; }
    legend(host, labels.map(function (l, i) { return [l + ' (' + vals[i] + ')', colors[i % colors.length]]; }));
  }

  function legend(host, items) {
    var d = document.createElement('div'); d.className = 'legend';
    d.innerHTML = items.map(function (i) { return '<span><i style="background:' + i[1] + '"></i>' + esc(i[0]) + '</span>'; }).join(''); host.appendChild(d);
  }

  function init() {
    document.querySelectorAll('.chart[data-chart]').forEach(function (h) {
      h.innerHTML = '';
      var t = h.getAttribute('data-chart');
      if (t === 'bar') bar(h, false); else if (t === 'hbar') bar(h, true); else if (t === 'line') line(h); else if (t === 'doughnut') doughnut(h);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  var lastW = window.innerWidth, timer = null;
  window.addEventListener('resize', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { if (Math.abs(window.innerWidth - lastW) > 20) { lastW = window.innerWidth; init(); } }, 250);
  });
  window.SPCharts = { init: init };
})();
