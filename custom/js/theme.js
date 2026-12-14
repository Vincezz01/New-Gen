/* Admin colour theme. Presentation only: sets CSS variables, saved in this browser (localStorage). */
(function () {
  var KEY = 'sgcrm_theme';
  var THEMES = {
    ocean:   { name: 'Ocean Blue (default)', color: '#1453b8' },
    indigo:  { name: 'Indigo',               color: '#4338ca' },
    violet:  { name: 'Violet',               color: '#6d28d9' },
    rose:    { name: 'Rose',                 color: '#be123c' },
    solar:   { name: 'Solar Orange',         color: '#c2410c' },
    emerald: { name: 'Emerald',              color: '#047857' },
    teal:    { name: 'Teal',                 color: '#0f766e' },
    slate:   { name: 'Slate',                color: '#334155' }
  };

  function rgb(h) { h = h.replace('#', ''); return [0, 2, 4].map(function (i) { return parseInt(h.substr(i, 2), 16); }); }
  function hex(a) { return '#' + a.map(function (v) { return ('0' + Math.round(v).toString(16)).slice(-2); }).join(''); }
  function mix(h, to, p) { var a = rgb(h), b = to === 'w' ? [255, 255, 255] : [0, 0, 0]; return hex(a.map(function (v, i) { return v + (b[i] - v) * p; })); }
  function valid(c) { return /^#[0-9a-f]{6}$/i.test(c || ''); }

  function resolve(v) {
    if (v && v.indexOf('custom:') === 0 && valid(v.slice(7))) return { key: 'custom', color: v.slice(7) };
    if (v && THEMES[v]) return { key: v, color: THEMES[v].color };
    return { key: 'ocean', color: THEMES.ocean.color };
  }

  function paint(color) {
    var s = document.documentElement.style, c = rgb(color);
    s.setProperty('--m-primary', color);
    s.setProperty('--m-primary-600', mix(color, 'k', .16));
    s.setProperty('--m-primary-100', mix(color, 'w', .84));
    s.setProperty('--m-primary-50', mix(color, 'w', .93));
    s.setProperty('--m-primary-rgb', c.join(','));
    s.setProperty('--m-hero-1', mix(color, 'k', .55));
    s.setProperty('--m-hero-2', color);
    s.setProperty('--m-hero-3', mix(color, 'w', .14));
    s.setProperty('--sb-primary', color);
    s.setProperty('--sb-primary-soft', 'rgba(' + c.join(',') + ',.08)');
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', color);
  }

  function read() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function write(v) { try { if (v) localStorage.setItem(KEY, v); else localStorage.removeItem(KEY); } catch (e) {} }

  var api = {
    themes: THEMES,
    current: function () { return resolve(read()); },
    apply: function (key, custom) {
      var v = key === 'custom' ? 'custom:' + custom : key;
      var r = resolve(v);
      paint(r.color);
      write(r.key === 'ocean' ? '' : (r.key === 'custom' ? 'custom:' + r.color : r.key));
      return r;
    }
  };
  window.SolarTheme = api;
  paint(resolve(read()).color);
})();
