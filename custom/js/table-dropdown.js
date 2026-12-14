/*
 * Row "Action" menus in tables.
 * The card, its scroll area and the table all clip their content, so an open
 * menu is switched to position:fixed and placed next to its button. It opens
 * upward when there is no room below. Works for every table, including rows
 * that DataTables loads later.
 */
(function ($) {
  'use strict';

  var openGroup = null;

  function place() {
    if (!openGroup || !document.body.contains(openGroup[0])) { openGroup = null; return; }

    var button = openGroup.children('[data-toggle="dropdown"]')[0];
    var menu = openGroup.children('.dropdown-menu')[0];
    if (!button || !menu) return;

    $(menu).css({ position: 'fixed', top: 0, left: 0, right: 'auto', bottom: 'auto', margin: 0, maxHeight: '', overflowY: '' });

    var origin = menu.getBoundingClientRect();
    var btn = button.getBoundingClientRect();
    var scale = origin.width / menu.offsetWidth || 1;   // allows for the --m-zoom page zoom
    var viewW = document.documentElement.clientWidth;
    var viewH = window.innerHeight;
    var gap = 6, edge = 8;

    var below = viewH - btn.bottom - gap - edge;
    var above = btn.top - gap - edge;
    var openUp = origin.height > below && above > below;
    var space = Math.max(openUp ? above : below, 80);
    var height = Math.min(origin.height, space);

    var top = openUp ? btn.top - gap - height : btn.bottom + gap;
    var left = btn.left;
    if (left + origin.width > viewW - edge) left = btn.right - origin.width;
    left = Math.max(edge, left);

    $(menu).css({
      top: (top - origin.top) / scale,
      left: (left - origin.left) / scale,
      maxHeight: height < origin.height ? height / scale : '',
      overflowY: height < origin.height ? 'auto' : ''
    });
  }

  $(document)
    .on('shown.bs.dropdown', function (e) {
      var group = $(e.target);
      if (!group.closest('table').length) return;
      openGroup = group;
      place();
    })
    .on('hidden.bs.dropdown', function (e) {
      var group = $(e.target);
      if (!group.closest('table').length) return;
      group.children('.dropdown-menu').removeAttr('style');
      if (openGroup && openGroup[0] === group[0]) openGroup = null;
    });

  // Keep the menu beside its button while the page or the table scrolls.
  window.addEventListener('scroll', place, true);
  window.addEventListener('resize', place);
})(jQuery);
