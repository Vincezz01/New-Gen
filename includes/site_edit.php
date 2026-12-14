<?php
/**
 * Edit-mode helpers for index.php?edit=1 (admin only, loaded inside the "Content & Design" preview frame).
 * It only talks to the parent admin page with postMessage; saving is done by that page's normal form.
 */
if (empty($EDIT)) return;
?>
<style>
[data-k],[data-c]{cursor:text;border-radius:4px;transition:outline-color .12s,background .12s}
[data-k]:hover,[data-c]:hover{outline:2px dashed #f26a1b;outline-offset:3px}
[data-k]:focus,[data-c]:focus{outline:2px solid #f26a1b;outline-offset:3px;background:rgba(242,106,27,.09)}
[data-logo]{cursor:pointer;position:relative;border-radius:8px}
[data-logo]:hover{outline:2px dashed #f26a1b;outline-offset:4px}
[data-logo]:hover::after{content:"Change logo";position:absolute;left:0;top:100%;margin-top:8px;background:#15171c;color:#fff;font:600 11px/1 system-ui,sans-serif;padding:6px 9px;border-radius:6px;white-space:nowrap;z-index:9}
.ed-link{display:inline-block;margin:0 0 12px;padding:5px 11px;border-radius:8px;background:#15171c;color:#fff;font:600 12px/1.2 system-ui,sans-serif}
.ed-link:hover{background:#f26a1b;color:#fff}
.ed-sec{margin-left:12px;vertical-align:middle}
.pkg .ed-link{margin:10px 0 0;text-align:center}
.logoimg[hidden],.gear[hidden],.nm[hidden]{display:none}
.logoimg{height:var(--logo);max-width:70vw;object-fit:contain}
header{position:static}
.track{animation:none!important}.marq{overflow-x:auto}
#menu{display:flex;position:static;flex-direction:row;flex-wrap:wrap;background:transparent;box-shadow:none;padding:6px 0 10px;min-width:0}
#menu a{color:#fff;padding:6px 10px}
.burger{display:none}
.bar{flex-wrap:wrap}

/* section frames + handles */
.blk{position:relative}
.blk:hover{outline:2px solid rgba(242,106,27,.55);outline-offset:-2px}
.blk.sel{outline:2px solid #f26a1b;outline-offset:-2px}
.blk.is-hidden{opacity:.38}
.blk.is-hidden::after{content:"Hidden on the live site";position:absolute;right:10px;top:10px;background:#15171c;color:#fff;font:600 11px/1 system-ui,sans-serif;padding:6px 9px;border-radius:6px}
.blk.drop-before::before,.blk.drop-after::before{content:"";position:absolute;left:0;right:0;height:5px;background:#f26a1b;z-index:30;border-radius:3px}
.blk.drop-before::before{top:0}.blk.drop-after::before{bottom:0}
.blk.dragging{opacity:.4}
.ed-bar{position:absolute;left:10px;top:10px;z-index:25;display:none;align-items:center;gap:2px;background:#15171c;color:#fff;border-radius:10px;padding:4px;font:600 12px/1 system-ui,sans-serif;box-shadow:0 8px 20px rgba(0,0,0,.35);text-align:left}
.blk:hover>.ed-bar,.blk.sel>.ed-bar{display:flex}
.ed-bar .grip{cursor:grab;padding:6px 8px;font-size:15px;letter-spacing:-2px}
.ed-bar .nm2{padding:0 8px 0 2px;white-space:nowrap;max-width:150px;overflow:hidden;text-overflow:ellipsis}
.ed-bar button{all:unset;cursor:pointer;width:26px;height:26px;border-radius:7px;text-align:center;line-height:26px;font-size:13px}
.ed-bar button:hover{background:#f26a1b}
.ed-bar [data-a=del]:hover{background:#dc2626}
.hero .ed-bar,.has-bg .ed-bar{outline:1px solid rgba(255,255,255,.5)}
</style>
<script>
(function () {
  var P = window.parent, ORIGIN = location.origin, root = document.documentElement, SEL = null, LAY = null, dragId = null;
  var NAMES = { hero: 'Hero', strip: 'Photo strip', services: 'Services', packages: 'Packages', projects: 'Installations', about: 'About', reviews: 'Client experiences', lead: 'Contact banner', faq: 'FAQ' };
  var heroEl = document.querySelector('[data-k="title"]');
  function post(m) { P.postMessage(m, ORIGIN); }
  function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function on(hex) { var m = /^#([0-9a-f]{6})$/i.exec(hex); if (!m) return null; var n = parseInt(m[1], 16); return .299 * (n >> 16) + .587 * ((n >> 8) & 255) + .114 * (n & 255) > 150 ? '#0F172A' : '#FFFFFF'; }
  function hero(title, hl) { if (!heroEl) return; var h = esc(title); if (hl) h = h.split(esc(hl)).join('<span>' + esc(hl) + '</span>'); heroEl.innerHTML = h; }
  function blks() { return Array.prototype.slice.call(document.querySelectorAll('.blk[data-sec]')); }
  function blk(id) { return document.querySelector('.blk[data-sec="' + id + '"]'); }
  function ids() { return blks().map(function (b) { return b.dataset.sec; }); }
  function sname(id) { return NAMES[id] || (LAY && LAY.custom[id] && LAY.custom[id].title) || 'Section'; }

  /* ---------- clicks ---------- */
  document.addEventListener('click', function (e) {
    var act = e.target.closest('.ed-bar [data-a]');
    if (act) { e.preventDefault(); e.stopPropagation(); post({ t: 'act', id: act.closest('.blk').dataset.sec, a: act.dataset.a }); return; }
    var logo = e.target.closest('[data-logo]');
    if (logo) { e.preventDefault(); e.stopPropagation(); if (!e.target.closest('[data-k]')) post({ t: 'logo' }); return; }
    if (e.target.closest('.ed-link')) return;
    var pgl = e.target.closest('a[data-page]');
    if (pgl) { e.preventDefault(); e.stopPropagation(); post({ t: 'page', id: pgl.dataset.page }); return; }
    var a = e.target.closest('a');
    if (a && (a.getAttribute('href') || '').charAt(0) === '#') return;
    if (e.target.closest('a,button')) { e.preventDefault(); e.stopPropagation(); }
  }, true);
  document.addEventListener('mousedown', function (e) {
    var b = e.target.closest('.blk[data-sec]'); if (b && b.dataset.sec !== SEL) post({ t: 'select', id: b.dataset.sec });
  }, true);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.matches('[data-k]:not([data-rich]),[data-c="title"]')) { e.preventDefault(); e.target.blur(); }
  });
  document.addEventListener('paste', function (e) {
    var el = e.target.closest('[data-k],[data-c]'); if (!el) return; e.preventDefault();
    var t = (e.clipboardData || window.clipboardData).getData('text');
    document.execCommand('insertText', false, el.hasAttribute('data-rich') ? t : t.replace(/\s+/g, ' '));
  });

  /* ---------- typing -> admin page ---------- */
  function sync(el) {
    if (el.hasAttribute('data-c')) {
      var b = el.closest('.blk'); if (!b) return;
      post({ t: 'cedit', id: b.dataset.sec, f: el.dataset.c, v: el.dataset.c === 'html' ? el.innerHTML : el.textContent.replace(/\s+/g, ' ').trim() });
      return;
    }
    var k = el.dataset.k, v = el.textContent.replace(/\s+/g, ' ').trim();
    document.querySelectorAll('[data-k="' + k + '"]').forEach(function (o) { if (o !== el && !o.hasAttribute('data-rich')) o.textContent = v; });
    post({ t: 'edit', k: k, v: v });
    if (el.hasAttribute('data-rich')) post({ t: 'rich', k: k, html: el.innerHTML });
  }
  document.addEventListener('input', function (e) { var el = e.target.closest('[data-k],[data-c]'); if (el) sync(el); });

  /* ---------- rich text commands (word-processor toolbar lives in the admin page) ---------- */
  var lastRich = null, lastSel = null, hold = false;
  function offs(root, rg) {                                    // selection as text offsets inside root (survives DOM changes)
    var a = document.createRange(); a.selectNodeContents(root); a.setEnd(rg.startContainer, rg.startOffset);
    var st = a.toString().length; a.setEnd(rg.endContainer, rg.endOffset); return { s: st, e: a.toString().length };
  }
  function restore(root, o) {
    var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT), n, pos = 0, r = document.createRange(), set = 0;
    r.selectNodeContents(root); r.collapse(true);
    while ((n = w.nextNode())) {
      var len = n.nodeValue.length;
      if (!set && o.s <= pos + len) { r.setStart(n, o.s - pos); set = 1; }
      if (set && o.e <= pos + len) { r.setEnd(n, o.e - pos); return r; }
      pos += len;
    }
    return r;
  }
  document.addEventListener('selectionchange', function () {
    if (hold || !document.hasFocus()) return;              // keep the selection while a toolbar dropdown/color picker is open
    var s = getSelection(); if (!s.rangeCount) return;
    var n = s.anchorNode, el = n && (n.nodeType === 1 ? n : n.parentElement), r = el && el.closest('[data-rich]');
    if (r) { lastRich = r; lastSel = offs(r, s.getRangeAt(0)); }
  });
  document.addEventListener('focusin', function (e) { hold = false; post({ t: 'focus', rich: !!e.target.closest('[data-rich]') }); });
  document.addEventListener('focusout', function () { setTimeout(function () { if (document.hasFocus() && (!document.activeElement || !document.activeElement.closest('[data-rich]'))) post({ t: 'focus', rich: false }); }, 0); });
  function run(c, v) {
    if (!lastRich) return;
    lastRich.focus(); if (lastSel) { var s = getSelection(); s.removeAllRanges(); s.addRange(restore(lastRich, lastSel)); }
    document.execCommand('styleWithCSS', false, true);
    if (c === 'link') { if (v) document.execCommand('createLink', false, v); }
    else if (c === 'size') {
      document.execCommand('fontSize', false, '7');
      lastRich.querySelectorAll('font[size="7"],span[style*="xxx-large"],span[style*="-webkit-xxx-large"]').forEach(function (n) {
        if (n.nodeName === 'SPAN') { n.style.fontSize = v + 'px'; return; }      // keep other styles (italic, color...) on the same span
        var sp = document.createElement('span'); sp.style.fontSize = v + 'px'; while (n.firstChild) sp.appendChild(n.firstChild); n.parentNode.replaceChild(sp, n);
      });
    }
    else if (c === 'block') document.execCommand('formatBlock', false, '<' + v + '>');
    else if (c === 'color') document.execCommand('foreColor', false, v);
    else if (c === 'bg') document.execCommand('hiliteColor', false, v);
    else document.execCommand(c, false, null);
    var s2 = getSelection(); if (s2.rangeCount && lastRich.contains(s2.anchorNode)) { var o2 = offs(lastRich, s2.getRangeAt(0)); if (o2.e > o2.s || !lastSel || lastSel.e === lastSel.s) lastSel = o2; }
    sync(lastRich);
  }

  /* ---------- drag & drop sections ---------- */
  function clearDrop() { blks().forEach(function (b) { b.classList.remove('drop-before', 'drop-after', 'dragging'); }); }
  document.addEventListener('dragstart', function (e) {
    var g = e.target.closest ? e.target.closest('.ed-bar .grip') : null; if (!g) { if (e.target.closest && e.target.closest('.blk')) e.preventDefault(); return; }
    var b = g.closest('.blk'); dragId = b.dataset.sec; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', dragId);
    try { e.dataTransfer.setDragImage(b, 20, 20); } catch (x) {}
    setTimeout(function () { b.classList.add('dragging'); }, 0);
  });
  document.addEventListener('dragover', function (e) {
    if (!dragId) return; var t = e.target.closest('.blk[data-sec]'); if (!t) return; e.preventDefault();
    clearDrop(); blk(dragId).classList.add('dragging');
    if (t.dataset.sec === dragId) return;
    var r = t.getBoundingClientRect(); t.classList.add(e.clientY > r.top + r.height / 2 ? 'drop-after' : 'drop-before');
  });
  document.addEventListener('drop', function (e) {
    if (!dragId) return; var t = e.target.closest('.blk[data-sec]'); if (!t || t.dataset.sec === dragId) { dragId = null; clearDrop(); return; }
    e.preventDefault();
    var r = t.getBoundingClientRect(), after = e.clientY > r.top + r.height / 2, d = blk(dragId);
    t.parentNode.insertBefore(d, after ? t.nextSibling : t);
    dragId = null; clearDrop(); post({ t: 'order', order: ids() });
  });
  document.addEventListener('dragend', function () { dragId = null; clearDrop(); });

  /* ---------- build / update the page from the layout sent by the admin page ---------- */
  function customMarkup(id) {
    return '<section id="' + id + '"><div class="wrap cs cs-none"><div class="cs-body"><h2 data-c="title" contenteditable="true" spellcheck="false"></h2><div class="rich" data-c="html" data-rich contenteditable="true"></div></div></div></section>';
  }
  function applyLayout(d) {
    var L = d.layout; if (!L) return; LAY = L; SEL = d.sel || null;
    var footer = document.getElementById('contact');
    Object.keys(L.custom).forEach(function (id) {
      if (!blk(id)) { var b = document.createElement('div'); b.className = 'blk'; b.dataset.sec = id; b.innerHTML = customMarkup(id); footer.parentNode.insertBefore(b, footer); }
    });
    blks().forEach(function (b) { if (!L.sec[b.dataset.sec]) b.remove(); });
    L.order.forEach(function (id) { var b = blk(id); if (b) footer.parentNode.insertBefore(b, footer); });
    var active = document.activeElement;
    L.order.forEach(function (id) {
      var b = blk(id), x = L.sec[id]; if (!b || !x) return;
      b.className = 'blk al-' + x.align + ' pt pb' + (x.bg ? ' has-bg' : '') + (x.hidden ? ' is-hidden' : '') + (SEL === id ? ' sel' : '');
      b.style.cssText = '--pt:' + x.pt + 'px;--pb:' + x.pb + 'px;margin-top:' + x.mt + 'px;margin-bottom:' + x.mb + 'px' + (x.bg ? ';--bg:' + x.bg + ';--fg:' + on(x.bg) : '');
      var bar = b.querySelector(':scope>.ed-bar');
      if (!bar) { bar = document.createElement('div'); bar.className = 'ed-bar'; bar.contentEditable = 'false'; b.insertBefore(bar, b.firstChild); }
      var custom = !!L.custom[id];
      var bh = '<span class="grip" draggable="true" title="Drag to move">⋮⋮</span><span class="nm2">' + esc(sname(id)) + '</span><button data-a="up" title="Move up">↑</button><button data-a="down" title="Move down">↓</button><button data-a="hide" title="Show or hide">' + (x.hidden ? '◌' : '◉') + '</button>' + (custom ? '<button data-a="del" title="Delete section">✕</button>' : '');
      if (bar.dataset.h !== bh) { bar.innerHTML = bh; bar.dataset.h = bh; }
      if (custom) {
        var c = L.custom[id], h = b.querySelector('[data-c="title"]'), body = b.querySelector('[data-c="html"]'), wrap = b.querySelector('.cs');
        if (h !== active && h.textContent !== c.title) h.textContent = c.title;
        if (body !== active && body !== lastRich && body.innerHTML !== c.html) body.innerHTML = c.html;
        var src = (d.cprev && d.cprev[id]) || c.img, im = wrap.querySelector('.cs-img');
        if (src) { if (!im) { im = document.createElement('div'); im.className = 'cs-img'; im.innerHTML = '<img alt="">'; wrap.insertBefore(im, wrap.firstChild); } if (im.firstChild.getAttribute('src') !== src) im.firstChild.src = src; }
        else if (im) im.remove();
        wrap.className = 'wrap cs cs-' + (src ? c.pos : 'none');
      }
    });
    var about = document.querySelector('[data-k="about"]');
    if (about && about !== active) { var ra = L.rich && L.rich.about; if (ra) { if (about.innerHTML !== ra) about.innerHTML = ra; } else if (about.textContent !== d.about) about.textContent = d.about; }
  }

  window.addEventListener('message', function (e) {
    if (e.origin !== ORIGIN || e.source !== P || !e.data) return;
    var d = e.data;
    if (d.t === 'hold') { hold = true; return; }
    if (d.t === 'cmd') { run(d.c, d.v); hold = false; return; }
    if (d.t === 'goto') { var b = blk(d.id); if (b) b.scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    if (d.t !== 'state') return;
    var active = document.activeElement;
    document.querySelectorAll('[data-k]').forEach(function (el) {
      if (el === active || el.dataset.k === 'title' || el.dataset.k === 'about') return;
      if (d[el.dataset.k] !== undefined && el.textContent !== d[el.dataset.k]) el.textContent = d[el.dataset.k];
    });
    if (heroEl && active !== heroEl) hero(d.title, d.highlight);
    var ph = document.querySelector('#pagehead h1');
    if (ph && d.pg) ph.innerHTML = d.pg.hl ? esc(d.pg.title).split(esc(d.pg.hl)).join('<span>' + esc(d.pg.hl) + '</span>') : esc(d.pg.title);
    if (d.nav) document.querySelectorAll('a[data-page]').forEach(function (a) { var n = d.nav[a.dataset.page]; if (n) { a.textContent = n.label; a.hidden = !n.on; } });
    if (/^#[0-9a-f]{6}$/i.test(d.navy)) { root.style.setProperty('--navy', d.navy); root.style.setProperty('--on-navy', on(d.navy)); }
    if (/^#[0-9a-f]{6}$/i.test(d.sun)) { root.style.setProperty('--sun', d.sun); root.style.setProperty('--on-sun', on(d.sun)); }
    root.style.setProperty('--logo', Math.min(96, Math.max(24, parseInt(d.logosize, 10) || 40)) + 'px');
    var img = document.querySelector('.logoimg'), gear = document.querySelector('.logo .gear'), nm = document.querySelector('.logo .nm');
    if (img) { if (d.logo) img.src = d.logo; img.hidden = !d.logo; }
    if (gear) gear.hidden = !!d.logo;
    if (nm) nm.hidden = !!(d.logo && !d.showname);
    applyHero(d.hero);
    applyLayout(d);
  });
  var heroKey = '';
  function applyHero(h) {
    var el = document.getElementById('home') || document.getElementById('pagehead'); if (!el || !h) return;
    var num = function (v, lo, hi, d) { v = parseInt(v, 10); return isNaN(v) ? d : Math.min(hi, Math.max(lo, v)); };
    el.style.setProperty('--ov', num(h.ov, 0, 90, 70) / 100); el.style.setProperty('--bx', num(h.x, 0, 100, 50) + '%');
    el.style.setProperty('--by', num(h.y, 0, 100, 78) + '%'); el.style.setProperty('--hh', num(h.h, 320, 900, 640) + 'px');
    var type = h.media && (h.type === 'image' || h.type === 'video') ? (h.video ? 'video' : 'image') : 'default';
    el.classList.remove('hm-default', 'hm-image', 'hm-video', 'dm-side', 'dm-full');
    el.classList.add('hm-' + type, h.dim === 'full' ? 'dm-full' : 'dm-side');
    var box = el.querySelector('.hero-media'), key = type + '|' + (type === 'default' ? '' : h.media);
    if (box && key !== heroKey) {
      heroKey = key; box.innerHTML = '';
      if (type !== 'default') {
        var m = document.createElement(type === 'video' ? 'video' : 'img');
        if (type === 'video') { m.muted = true; m.loop = true; m.autoplay = true; m.playsInline = true; m.setAttribute('muted', ''); }
        else m.alt = '';
        m.src = h.media; box.appendChild(m);
        if (type === 'video') { var pr = m.play(); if (pr && pr.catch) pr.catch(function () {}); }
      }
    }
  }
  post({ t: 'ready' });
})();
</script>
