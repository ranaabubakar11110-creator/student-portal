/* Student Portal - UI behaviour (no dependencies) */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Sidebar / public nav / dropdown ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (t.closest('[data-sidebar-toggle]')) { document.body.classList.toggle('sidebar-open'); }
    if (t.closest('[data-sidebar-close]')) { document.body.classList.remove('sidebar-open'); }
    if (t.closest('[data-pub-toggle]')) { var l = $('#pubLinks'); if (l) l.classList.toggle('open'); }
    var dd = t.closest('[data-dropdown]');
    $$('.dropdown.open').forEach(function (d) { if (!dd || d !== dd.parentNode) d.classList.remove('open'); });
    if (dd) { dd.parentNode.classList.toggle('open'); }
    var x = t.closest('[data-dismiss]');
    if (x) { var a = x.closest('.alert'); if (a) a.remove(); }
  });
  setTimeout(function () { $$('.alert-success').forEach(function (a) { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 500); }); }, 6000);

  /* ---------- Modals (with fill-from-data for edit forms) ---------- */
  function openModal(id, btn) {
    var m = document.getElementById(id); if (!m) return;
    var form = $('form', m);
    if (form && btn) {
      if (btn.hasAttribute('data-fill')) {
        var data = {}; try { data = JSON.parse(btn.getAttribute('data-fill')); } catch (err) {}
        form.reset();
        Object.keys(data).forEach(function (k) {
          var el = form.elements[k]; if (!el) return;
          if (el.type === 'checkbox') { el.checked = !!Number(data[k]); }
          else if (el.type === 'radio' || (el.length && el[0] && el[0].type === 'radio')) { $$('input[name="' + k + '"]', form).forEach(function (r) { r.checked = (r.value === String(data[k])); }); }
          else { el.value = data[k] === null ? '' : data[k]; }
        });
      } else if (btn.hasAttribute('data-new')) {
        form.reset(); var idf = form.elements.id; if (idf) idf.value = 0;
      }
      var tt = btn.getAttribute('data-title'); var h = $('[data-modal-title]', m); if (tt && h) h.textContent = tt;
      $$('[data-show-edit]', m).forEach(function (el) { el.style.display = btn.hasAttribute('data-fill') ? '' : 'none'; });
      $$('[data-show-new]', m).forEach(function (el) { el.style.display = btn.hasAttribute('data-fill') ? 'none' : ''; });
    }
    m.classList.add('open'); m.setAttribute('aria-hidden', 'false');
    var f = $('input:not([type=hidden]):not([readonly]), select, textarea', m); if (f) setTimeout(function () { f.focus(); }, 60);
    document.dispatchEvent(new CustomEvent('modal:open', { detail: { modal: m, button: btn } }));
  }
  function closeModal(m) { m.classList.remove('open'); m.setAttribute('aria-hidden', 'true'); }
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open-modal]'); if (o) { e.preventDefault(); openModal(o.getAttribute('data-open-modal'), o); return; }
    if (e.target.closest('[data-close-modal]')) { closeModal(e.target.closest('.modal')); return; }
    if (e.target.classList && e.target.classList.contains('modal')) closeModal(e.target);
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') $$('.modal.open').forEach(closeModal); });

  /* ---------- Confirm dialogs ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target; var msg = f.getAttribute('data-confirm') || (e.submitter && e.submitter.getAttribute('data-confirm'));
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    var btn = e.submitter || $('button[type=submit]', f);
    if (btn && !btn.hasAttribute('data-nolock')) { setTimeout(function () { btn.setAttribute('disabled', 'disabled'); btn.style.opacity = '.7'; }, 0); setTimeout(function () { btn.removeAttribute('disabled'); btn.style.opacity = ''; }, 6000); }
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-confirm]'); if (a && !window.confirm(a.getAttribute('data-confirm'))) e.preventDefault();
  });

  /* ---------- Tabs ---------- */
  $$('[data-tabs]').forEach(function (wrap) {
    var btns = $$('.tab-btn', wrap), panels = $$('.tab-panel', wrap.parentNode);
    function show(id) { btns.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-tab') === id); }); panels.forEach(function (p) { p.classList.toggle('active', p.id === id); }); }
    btns.forEach(function (b) { b.addEventListener('click', function () { show(b.getAttribute('data-tab')); history.replaceState(null, '', '#' + b.getAttribute('data-tab')); }); });
    var h = location.hash.replace('#', ''); if (h && btns.some(function (b) { return b.getAttribute('data-tab') === h; })) show(h);
  });

  /* ---------- Pills filter (data-filter-group) ---------- */
  $$('[data-pills]').forEach(function (g) {
    var target = $(g.getAttribute('data-pills'));
    $$('.pill', g).forEach(function (p) {
      p.addEventListener('click', function () {
        $$('.pill', g).forEach(function (x) { x.classList.remove('active'); }); p.classList.add('active');
        var v = p.getAttribute('data-value');
        $$('[data-status]', target || document).forEach(function (r) { var show = (v === 'all' || r.getAttribute('data-status') === v); r.setAttribute('data-filtered', show ? '0' : '1'); r.style.display = show ? '' : 'none'; });
        if (target && target._refresh) target._refresh();
      });
    });
  });

  /* ---------- Interactive tables: search, sort, paginate ---------- */
  $$('table[data-table]').forEach(function (tbl) {
    var per = parseInt(tbl.getAttribute('data-table'), 10) || 10, page = 1, q = '';
    var body = tbl.tBodies[0]; if (!body) return;
    var wrap = tbl.closest('.table-wrap') || tbl.parentNode;
    var rowsAll = function () { return Array.prototype.slice.call(body.rows).filter(function (r) { return !r.hasAttribute('data-empty'); }); };
    if (rowsAll().length === 0) return;
    var tools = document.createElement('div'); tools.className = 'table-tools';
    tools.innerHTML = '<div class="search-box"><svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><input type="search" placeholder="Search in table..."></div><span class="small text-muted" data-count></span>';
    wrap.parentNode.insertBefore(tools, wrap);
    var pager = document.createElement('div'); pager.className = 'table-pager'; wrap.parentNode.insertBefore(pager, wrap.nextSibling);
    function visibleRows() { return rowsAll().filter(function (r) { var st = r.style.display === 'none' && r.getAttribute('data-hidden-by') !== 'page'; return !st && (!q || r.textContent.toLowerCase().indexOf(q) > -1); }); }
    function render() {
      var all = rowsAll();
      var matching = all.filter(function (r) { return r.getAttribute('data-filtered') !== '1' && (!q || r.textContent.toLowerCase().indexOf(q) > -1); });
      var pages = Math.max(1, Math.ceil(matching.length / per)); if (page > pages) page = pages;
      all.forEach(function (r) { r.style.display = 'none'; });
      matching.slice((page - 1) * per, page * per).forEach(function (r) { r.style.display = ''; });
      $('[data-count]', tools).textContent = matching.length + ' record' + (matching.length === 1 ? '' : 's');
      var html = '<span>Page ' + page + ' of ' + pages + '</span><div class="pager-btns"><button type="button" data-p="prev"' + (page === 1 ? ' disabled' : '') + '>&lsaquo; Prev</button>';
      for (var i = 1; i <= pages && i <= 7; i++) html += '<button type="button" data-p="' + i + '" class="' + (i === page ? 'on' : '') + '">' + i + '</button>';
      html += '<button type="button" data-p="next"' + (page === pages ? ' disabled' : '') + '>Next &rsaquo;</button></div>';
      pager.innerHTML = html; pager.style.display = pages > 1 ? '' : 'none';
    }
    tbl._refresh = function () { page = 1; render(); };
    pager.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; var v = b.getAttribute('data-p'); page = v === 'prev' ? page - 1 : v === 'next' ? page + 1 : parseInt(v, 10); render(); });
    $('input', tools).addEventListener('input', function (e) { q = e.target.value.toLowerCase().trim(); page = 1; render(); });
    $$('th.sortable', tbl).forEach(function (th, idx) {
      th.addEventListener('click', function () {
        var asc = !th.classList.contains('asc'); $$('th', tbl).forEach(function (x) { x.classList.remove('asc', 'desc'); }); th.classList.add(asc ? 'asc' : 'desc');
        var col = th.cellIndex, rows = rowsAll();
        rows.sort(function (a, b) {
          var x = (a.cells[col].getAttribute('data-sort') || a.cells[col].textContent).trim(), y = (b.cells[col].getAttribute('data-sort') || b.cells[col].textContent).trim();
          var nx = parseFloat(x.replace(/[^0-9.\-]/g, '')), ny = parseFloat(y.replace(/[^0-9.\-]/g, ''));
          var r = (!isNaN(nx) && !isNaN(ny) && /^[\d\s.,%\-\/]+$/.test(x + y)) ? nx - ny : x.localeCompare(y, undefined, { numeric: true });
          return asc ? r : -r;
        });
        rows.forEach(function (r) { body.appendChild(r); }); render();
      });
    });
    render();
  });

  /* ---------- Password: show/hide + strength ---------- */
  $$('[data-pw-toggle]').forEach(function (b) { b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }); });
  $$('[data-pw-meter]').forEach(function (inp) {
    var m = document.createElement('div'); m.className = 'pw-meter'; m.innerHTML = '<span></span>'; inp.parentNode.parentNode.insertBefore(m, inp.parentNode.nextSibling);
    inp.addEventListener('input', function () {
      var v = inp.value, s = 0; if (v.length >= 8) s++; if (/[A-Z]/.test(v)) s++; if (/[0-9]/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++; if (v.length >= 12) s++;
      var bar = m.firstChild; bar.style.width = (v ? Math.max(15, s * 20) : 0) + '%'; bar.style.background = s <= 2 ? '#dc2626' : s === 3 ? '#d97706' : '#16a34a';
    });
  });

  /* ---------- Register: role switch ---------- */
  var roleSel = $('[data-role-switch]');
  if (roleSel) {
    var sync = function () { $$('[data-role-fields]').forEach(function (f) { var on = f.getAttribute('data-role-fields') === roleSel.value; f.style.display = on ? '' : 'none'; $$('input,select,textarea', f).forEach(function (i) { i.disabled = !on; }); }); };
    roleSel.addEventListener('change', sync); sync();
    $$('[data-role-pick]').forEach(function (b) { b.addEventListener('click', function () { roleSel.value = b.getAttribute('data-role-pick'); $$('[data-role-pick]').forEach(function (x) { x.classList.toggle('active', x === b); }); sync(); }); });
  }

  /* ---------- Attendance helpers ---------- */
  $$('[data-mark-all]').forEach(function (b) { b.addEventListener('click', function () { $$('input[type=radio][value="' + b.getAttribute('data-mark-all') + '"]').forEach(function (r) { r.checked = true; }); }); });

  /* ---------- Misc ---------- */
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  $$('input[type=file][data-filename]').forEach(function (inp) { inp.addEventListener('change', function () { var t = $(inp.getAttribute('data-filename')); if (t) t.textContent = inp.files[0] ? inp.files[0].name : ''; }); });
  $$('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });
})();
