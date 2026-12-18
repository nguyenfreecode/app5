/* Bieu do SVG nho, khong phu thuoc thu vien ngoai (chay offline). */
function monChart(el, series, opt) {
  opt = opt || {};
  var w = el.clientWidth || 400, h = opt.h || 90, pad = 4, max = opt.max, min = opt.min || 0;
  var all = [].concat.apply([], series.map(function (s) { return s.data.filter(function (v) { return v !== null; }); }));
  if (max === undefined) max = Math.max.apply(null, all.concat([1])) * 1.1;
  var n = Math.max.apply(null, series.map(function (s) { return s.data.length; })) || 1;
  var out = '<svg width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '">';
  [0.25, 0.5, 0.75].forEach(function (f) { var y = pad + (h - 2 * pad) * f; out += '<line x1="0" x2="' + w + '" y1="' + y + '" y2="' + y + '" stroke="currentColor" stroke-opacity=".12"/>'; });
  series.forEach(function (s) {
    var pts = [];
    s.data.forEach(function (v, i) {
      if (v === null || v === undefined) return;
      var x = n > 1 ? pad + (w - 2 * pad) * i / (n - 1) : w / 2;
      var y = h - pad - (h - 2 * pad) * Math.min(1, Math.max(0, (v - min) / (max - min || 1)));
      pts.push(x.toFixed(1) + ',' + y.toFixed(1));
    });
    if (pts.length) out += '<polyline fill="none" stroke="' + s.color + '" stroke-width="1.6" points="' + pts.join(' ') + '"/>';
  });
  el.innerHTML = out + '</svg>';
}
function monBytes(b) { if (b === null || b === undefined) return '—'; var u = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0; while (b >= 1024 && i < 4) { b /= 1024; i++; } return b.toFixed(i > 1 ? 1 : 0) + ' ' + u[i]; }
function monBar(pct, warn, crit) { if (pct === null || pct === undefined) return '<div class="text-muted">—</div>'; var c = pct >= crit ? 'danger' : pct >= warn ? 'warning' : 'success'; return '<div class="progress" style="height:8px"><div class="progress-bar bg-' + c + '" style="width:' + Math.min(100, pct) + '%"></div></div>'; }
