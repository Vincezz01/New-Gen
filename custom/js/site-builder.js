/* Content & Design builder (admin > Website > Content & Design).
   Talks to the live preview frame (index.php?edit=1) with postMessage and keeps the page layout as JSON
   in the form field "layout", which website.php validates and saves with the rest of the form. */
(function () {
  var C = window.SITE_BUILDER || {}, LS = C.layouts || {}, cur = C.page || 'home', L = LS[cur], form = document.getElementById('siteForm'), frame = document.getElementById('sitePreview');
  if (!form || !frame || !L) return;
  Object.keys(LS).forEach(function (k) {            // PHP encodes an empty map as []
    var x = LS[k]; if (Array.isArray(x.custom)) x.custom = {}; if (Array.isArray(x.rich)) x.rich = {}; if (Array.isArray(x.sec)) x.sec = {};
  });
  var ready = false, dirty = false, saving = false, sel = null, logoUrl = null, preview = {};
  var oldLogo = C.oldLogo || '';
  var NAMES = { hero: 'Hero / Home', strip: 'Photo strip', services: 'Services', packages: 'Solar packages', projects: 'Installations', about: 'About', reviews: 'Client experiences', lead: 'Contact banner', faq: 'FAQ', phero: 'Page header', areas: 'Service areas' };
  var textKeys = ['name', 'title', 'highlight', 'sub', 'promo', 'about', 'projects', 'areas', 'reviews', 'phone', 'email', 'address', 'bio', 'svc_title', 'svc_sub', 'case_metric', 'case_quote', 'case_by', 'cta_title', 'hours', 'tagline'];
  Object.keys(C.pages || {}).forEach(function (p) { ['eyebrow', 'sub'].forEach(function (f) { textKeys.push('pg_' + p + '_' + f); }); });
  function $(s, c) { return (c || document).querySelector(s); }
  function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
  function val(n) { var el = form.elements[n]; return el ? el.value : ''; }
  function name(id) { return NAMES[id] || (L.custom[id] && L.custom[id].title) || 'Custom section'; }

  /* ---------- state -> preview ---------- */
  var heroUrl = '', heroVideo = null;
  function state() {
    var old = form.elements.oldlook.checked, none = form.elements.nologo.checked || old;
    var st = { t: 'state', navy: old ? '#0F172A' : val('navy'), sun: old ? '#FACC15' : val('sun'), logosize: val('logosize'),
               showname: form.elements.showname.checked, logo: none ? '' : (logoUrl || oldLogo), layout: L, sel: sel, cprev: preview };
    textKeys.forEach(function (k) { st[k] = val(k); });
    st.pg = { title: val('pg_' + cur + '_title'), hl: val('pg_' + cur + '_hl') };
    st.nav = {}; Object.keys(C.pages || {}).forEach(function (p) { var on = form.elements['nav_' + p + '_on']; st.nav[p] = { on: p === 'home' || (on && on.checked), label: val('nav_' + p) || C.pages[p].label }; });
    var ht = val('hero_type') || 'default', hm = heroUrl || C.heroMedia || '';
    if (!hm) ht = 'default';
    st.hero = { type: ht, media: hm, video: heroVideo !== null ? heroVideo : /\.(mp4|webm)$/i.test(hm), ov: val('hero_overlay'), x: val('hero_x'), y: val('hero_y'), h: val('hero_height'), dim: val('hero_dim') };
    return st;
  }
  function push() { if (ready && frame.contentWindow) frame.contentWindow.postMessage(state(), location.origin); }
  function mark(on) {
    dirty = on; var d = $('#waDirty'); d.classList.toggle('on', on);
    d.querySelector('i').className = 'fa ' + (on ? 'fa-circle' : 'fa-check-circle'); d.querySelector('span').textContent = on ? 'Unsaved changes' : 'All changes saved';
  }
  function changed() { mark(true); renderList(); push(); }
  function logoPreview() {
    var none = form.elements.nologo.checked || form.elements.oldlook.checked, src = none ? '' : (logoUrl || oldLogo), img = $('#logoPrev'), gear = $('.wa-logo-prev .gear');
    img.hidden = !src; gear.hidden = !!src; if (src) img.src = src;
  }

  /* ---------- section list (left of the settings) ---------- */
  var dragLi = null;
  function renderList() {
    var ul = $('#secList'); ul.innerHTML = '';
    L.order.forEach(function (id, i) {
      var x = L.sec[id], li = document.createElement('li');
      li.draggable = true; li.dataset.id = id; li.className = (sel === id ? 'on ' : '') + (x.hidden ? 'off' : '');
      li.innerHTML = '<span class="grip" title="Drag to reorder">⋮⋮</span><button type="button" class="nm" data-do="pick"></button>' +
        '<button type="button" data-do="up" title="Move up"' + (i === 0 ? ' disabled' : '') + '><i class="fa fa-arrow-up"></i></button>' +
        '<button type="button" data-do="down" title="Move down"' + (i === L.order.length - 1 ? ' disabled' : '') + '><i class="fa fa-arrow-down"></i></button>' +
        '<button type="button" data-do="hide" title="Show or hide"><i class="fa ' + (x.hidden ? 'fa-eye-slash' : 'fa-eye') + '"></i></button>';
      li.querySelector('.nm').textContent = name(id) + (L.custom[id] ? ' ✎' : '');
      ul.appendChild(li);
    });
  }
  function move(id, dir) { var i = L.order.indexOf(id), j = i + dir; if (i < 0 || j < 0 || j >= L.order.length) return; L.order.splice(i, 1); L.order.splice(j, 0, id); changed(); }
  function moveTo(id, target, after) {
    L.order.splice(L.order.indexOf(id), 1); var t = L.order.indexOf(target); L.order.splice(after ? t + 1 : t, 0, id); changed();
  }
  $('#secList').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return; var id = b.closest('li').dataset.id;
    if (b.dataset.do === 'pick') { select(id, true); }
    if (b.dataset.do === 'up') move(id, -1);
    if (b.dataset.do === 'down') move(id, 1);
    if (b.dataset.do === 'hide') { L.sec[id].hidden = !L.sec[id].hidden; if (sel === id) fillSettings(); changed(); }
  });
  $('#secList').addEventListener('dragstart', function (e) { var li = e.target.closest('li'); if (!li) return; dragLi = li.dataset.id; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', dragLi); });
  $('#secList').addEventListener('dragover', function (e) {
    var li = e.target.closest('li'); if (!dragLi || !li) return; e.preventDefault();
    $all('#secList li').forEach(function (x) { x.classList.remove('dz-before', 'dz-after'); });
    if (li.dataset.id !== dragLi) { var r = li.getBoundingClientRect(); li.classList.add(e.clientY > r.top + r.height / 2 ? 'dz-after' : 'dz-before'); }
  });
  $('#secList').addEventListener('drop', function (e) {
    var li = e.target.closest('li'); if (!dragLi || !li || li.dataset.id === dragLi) { dragLi = null; renderList(); return; }
    e.preventDefault(); var r = li.getBoundingClientRect(), after = e.clientY > r.top + r.height / 2, id = dragLi; dragLi = null; moveTo(id, li.dataset.id, after);
  });
  $('#secList').addEventListener('dragend', function () { dragLi = null; renderList(); });

  /* ---------- section settings ---------- */
  function select(id, scroll) {
    sel = id; $('#secSettings').hidden = !id; fillSettings(); renderList(); push();
    if (id && scroll && frame.contentWindow) frame.contentWindow.postMessage({ t: 'goto', id: id }, location.origin);
    if (id) { var d = $('#secSettings details'); if (d) d.open = true; }
  }
  function fillSettings() {
    if (!sel || !L.sec[sel]) return; var x = L.sec[sel], c = L.custom[sel];
    $('#secTitle').textContent = name(sel);
    $all('#secAlign button').forEach(function (b) { b.classList.toggle('on', b.dataset.align === x.align); });
    $all('#secSettings [data-s]').forEach(function (i) {
      var k = i.dataset.s; if (i.type === 'checkbox') i.checked = !!x[k]; else i.value = k === 'bg' ? (x.bg || '#ffffff') : x[k];
    });
    $('#secCustom').hidden = !c;
    if (c) { $('#secSettings [data-c="title"]').value = c.title; $('#secSettings [data-c="pos"]').value = c.pos; }
  }
  $('#secAlign').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b || !sel) return; L.sec[sel].align = b.dataset.align; fillSettings(); changed(); });
  $('#secSettings').addEventListener('input', function (e) {
    var i = e.target; if (!sel) return;
    if (i.dataset.s) {
      var k = i.dataset.s, x = L.sec[sel];
      if (i.type === 'checkbox') x[k] = i.checked;
      else if (k === 'bg') x.bg = i.value;
      else if (k === 'label') x.label = i.value;
      else x[k] = Math.max(0, Math.min(k[0] === 'p' ? 300 : 200, parseInt(i.value, 10) || 0));
      changed(); if (k === 'hidden') renderList();
    }
    if (i.dataset.c === 'title' && L.custom[sel]) {
      var c = L.custom[sel], was = c.title.slice(0, 30); c.title = i.value;
      if (L.sec[sel].label === was || L.sec[sel].label === 'New section') L.sec[sel].label = i.value.slice(0, 30) || 'Section';
      $('#secTitle').textContent = name(sel); $('#secSettings [data-s="label"]').value = L.sec[sel].label; changed();
    }
  });
  $('#secSettings').addEventListener('change', function (e) {
    if (e.target.dataset.c === 'pos' && sel) { L.custom[sel].pos = e.target.value; changed(); }
  });
  $('#secResetSpace').addEventListener('click', function () {
    if (!sel) return; var d = (C.defaults && C.defaults[sel]) || [72, 72]; Object.assign(L.sec[sel], { pt: d[0], pb: d[1], mt: 0, mb: 0 }); fillSettings(); changed();
  });
  $('#secBgClear').addEventListener('click', function () { if (!sel) return; L.sec[sel].bg = ''; fillSettings(); changed(); });

  /* ---------- custom sections ---------- */
  function fileInput(id, create) {
    var el = $('#cimgBox input[data-id="' + id + '"]');
    if (!el && create) {
      el = document.createElement('input'); el.type = 'file'; el.name = 'cimg_' + id; el.accept = 'image/*'; el.dataset.id = id; $('#cimgBox').appendChild(el);
      el.addEventListener('change', function () {
        if (preview[id]) URL.revokeObjectURL(preview[id]);
        if (el.files[0]) { preview[id] = URL.createObjectURL(el.files[0]); if (L.custom[id].pos === 'none') L.custom[id].pos = 'left'; } else delete preview[id];
        if (sel === id) fillSettings(); changed();
      });
    }
    return el;
  }
  $('#secImgBtn').addEventListener('click', function () { if (sel && L.custom[sel]) fileInput(sel, true).click(); });
  $('#secImgDel').addEventListener('click', function () {
    if (!sel || !L.custom[sel]) return; var el = fileInput(sel, false); if (el) el.remove(); delete preview[sel]; L.custom[sel].img = ''; changed();
  });
  function addSection(pos) {
    if (Object.keys(L.custom).length >= 12) { alert('You can add up to 12 custom sections.'); return; }
    var id; do { id = 'c' + Math.random().toString(36).replace(/[^a-z0-9]/g, '').slice(0, 7).padEnd(5, 'x'); } while (L.sec[id]);
    L.custom[id] = { title: 'New section', html: '<p>Write your text here. Select it to change the font, size, color and alignment.</p>', img: '', pos: pos };
    L.sec[id] = { align: 'left', pt: 72, pb: 72, mt: 0, mb: 0, bg: '', hidden: false, menu: true, label: 'New section' };
    var at = sel && L.order.indexOf(sel) > -1 ? L.order.indexOf(sel) + 1 : L.order.length; L.order.splice(at, 0, id);
    mark(true); select(id, false); setTimeout(function () { frame.contentWindow.postMessage({ t: 'goto', id: id }, location.origin); }, 150);
  }
  function removeSection(id) {
    if (!L.custom[id] || !confirm('Delete this section?')) return;
    var el = fileInput(id, false); if (el) el.remove(); delete preview[id];
    delete L.custom[id]; delete L.sec[id]; L.order.splice(L.order.indexOf(id), 1); if (sel === id) { sel = null; $('#secSettings').hidden = true; } changed();
  }
  $('#secDelete').addEventListener('click', function () { removeSection(sel); });
  $('#addSecBtn').addEventListener('click', function (e) { e.stopPropagation(); var m = $('#addMenu'); m.hidden = !m.hidden; });
  $('#addMenu').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; $('#addMenu').hidden = true; addSection(b.dataset.tpl); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.wa-menuwrap')) $('#addMenu').hidden = true; });

  /* ---------- word-processor toolbar ---------- */
  var fmt = $('#waFmt');
  function cmd(c, v) { frame.contentWindow.postMessage({ t: 'cmd', c: c, v: v }, location.origin); }
  fmt.addEventListener('mousedown', function (e) {
    if (!e.target.closest('select,input')) e.preventDefault();
    else if (!fmt.classList.contains('off')) frame.contentWindow.postMessage({ t: 'hold' }, location.origin);   // keep the text selection while the dropdown has focus
  });
  fmt.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || fmt.classList.contains('off')) return;
    if (b.dataset.cmd) cmd(b.dataset.cmd);
    if (b.dataset.fmt === 'link') { var u = prompt('Link address (https://…)', 'https://'); if (u && /^(https?:\/\/|mailto:|tel:)/i.test(u.trim())) cmd('link', u.trim()); }
  });
  fmt.addEventListener('change', function (e) {
    var t = e.target; if (fmt.classList.contains('off') || !t.dataset.fmt) return;
    if (t.dataset.fmt === 'block') cmd('block', t.value);
    if (t.dataset.fmt === 'size' && t.value) { cmd('size', t.value); t.value = ''; }
    if (t.dataset.fmt === 'color') cmd('color', t.value);
    if (t.dataset.fmt === 'bg') cmd('bg', t.value);
  });

  /* ---------- messages from the preview ---------- */
  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || e.source !== frame.contentWindow || !e.data) return;
    var d = e.data;
    if (d.t === 'ready') { ready = true; push(); }
    else if (d.t === 'page' && C.pages && C.pages[d.id]) { var ps = $('#pageSel'); ps.value = d.id; switchPage(d.id); }
    else if (d.t === 'logo') $('#logoFile').click();
    else if (d.t === 'edit' && textKeys.indexOf(d.k) > -1 && form.elements[d.k]) { form.elements[d.k].value = d.v; mark(true); }
    else if (d.t === 'rich' && d.k === 'about') { L.rich = L.rich || {}; L.rich.about = d.html; mark(true); }
    else if (d.t === 'cedit' && L.custom[d.id]) {
      if (d.f === 'html') L.custom[d.id].html = d.v;
      else { var c = L.custom[d.id], was = c.title.slice(0, 30); c.title = d.v; if (L.sec[d.id].label === was || L.sec[d.id].label === 'New section') L.sec[d.id].label = d.v.slice(0, 30) || 'Section'; if (sel === d.id) fillSettings(); }
      mark(true); renderList();
    }
    else if (d.t === 'order' && Array.isArray(d.order)) { L.order = d.order.filter(function (id) { return L.sec[id]; }); changed(); }
    else if (d.t === 'select') select(d.id, false);
    else if (d.t === 'focus') fmt.classList.toggle('off', !d.rich);
    else if (d.t === 'act') {
      if (d.a === 'up') move(d.id, -1); else if (d.a === 'down') move(d.id, 1);
      else if (d.a === 'hide') { L.sec[d.id].hidden = !L.sec[d.id].hidden; if (sel === d.id) fillSettings(); changed(); }
      else if (d.a === 'del') removeSection(d.id);
    }
  });
  frame.addEventListener('load', function () { ready = true; push(); });

  /* ---------- page switcher: each page has its own layout ---------- */
  function showPageBoxes() {
    $all('[data-pgbox]').forEach(function (b) { b.hidden = b.dataset.pgbox !== cur; });
    var h = $('#pgHome'); if (h) h.hidden = cur !== 'home';
  }
  function switchPage(id) {
    if (!LS[id] || id === cur) return;
    cur = id; L = LS[id]; sel = null; $('#secSettings').hidden = true; ready = false;
    renderList(); showPageBoxes(); form.elements.curpage.value = id;
    try { history.replaceState(null, '', 'website.php?tab=content&page=' + id); } catch (x) {}
    frame.src = C.pages[id].url + '?edit=1';
  }
  $('#pageSel').addEventListener('change', function () { switchPage(this.value); });
  showPageBoxes();

  /* ---------- the rest of the form ---------- */
  form.addEventListener('input', function (e) {
    if (e.target.name === 'about' && L.rich) delete L.rich.about;    // typing in the plain box replaces the formatted text
    if (e.target.closest('#secSettings') || e.target.closest('#waFmt')) return;
    mark(true); push();
  });
  form.addEventListener('change', function (e) {
    if (e.target.closest('#secSettings') || e.target.closest('#cimgBox') || e.target.closest('#waFmt')) return;
    if (e.target.id === 'logoFile') { if (logoUrl) URL.revokeObjectURL(logoUrl); logoUrl = e.target.files[0] ? URL.createObjectURL(e.target.files[0]) : null; if (logoUrl) form.elements.nologo.checked = false; }
    logoPreview(); mark(true); push();
  });
  form.addEventListener('submit', function () {
    // only keep an uploaded picture's input when its section still exists
    $all('#cimgBox input').forEach(function (i) { if (!Object.keys(LS).some(function (k) { return LS[k].custom[i.dataset.id]; })) i.remove(); });
    form.elements.layouts.value = JSON.stringify(LS); form.elements.curpage.value = cur; saving = true;
  });
  window.addEventListener('beforeunload', function (e) { if (dirty && !saving) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------- preview size: drawn at a real device width, scaled to fit ---------- */
  var mode = 'desktop', box = $('#waBrowser'), view = $('#waView'), stage = box.parentNode;
  function fit() {
    var w = { desktop: 1200, tablet: 820, mobile: 390 }[mode], k = Math.min(1, (stage.clientWidth - 32) / w), vh = Math.max(520, window.innerHeight - 250);
    box.style.width = Math.round(w * k) + 'px'; view.style.height = vh + 'px';
    frame.style.width = w + 'px'; frame.style.height = Math.round(vh / k) + 'px'; frame.style.transform = 'scale(' + k + ')';
  }
  fit(); window.addEventListener('resize', fit);
  $('#waDevice').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    Array.prototype.forEach.call(this.children, function (x) { x.classList.toggle('on', x === b); });
    mode = b.dataset.w; fit();
  });

  renderList();

  /* ---------- hero background ---------- */
  var hf = $('#heroFile');
  if (hf) hf.addEventListener('change', function () {
    if (heroUrl) { URL.revokeObjectURL(heroUrl); heroUrl = ''; }
    var f = hf.files && hf.files[0]; heroVideo = null;
    if (f) {
      heroUrl = URL.createObjectURL(f); heroVideo = /^video\//.test(f.type) || /\.(mp4|webm|m4v)$/i.test(f.name);
      var r = form.querySelector('input[name=hero_type][value=' + (heroVideo ? 'video' : 'image') + ']'); if (r) r.checked = true;
    }
    changed();
  });
  $all('[data-out]').forEach(function (o) {
    var inp = form.elements[o.dataset.out];
    if (inp) inp.addEventListener('input', function () { o.textContent = inp.value + (o.dataset.u || ''); });
  });
})();
