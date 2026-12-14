(() => {
  const sidebar   = document.getElementById('sbSidebar');
  const toggleBtn = document.getElementById('sbToggleBtn');
  const openBtn   = document.getElementById('sbOpenBtn');
  const overlay   = document.getElementById('sbOverlay');
  const drawerMq  = window.matchMedia('(max-width: 1024px)');
  const isDrawer  = () => drawerMq.matches;

  // ----- Drawer (tablet + phone) -----
  const openDrawer = () => {
    sidebar.classList.add('mobile-open');
    overlay.hidden = false;
    openBtn.setAttribute('aria-expanded', 'true');
    document.body.classList.add('sb-no-scroll');
  };
  const closeDrawer = () => {
    sidebar.classList.remove('mobile-open');
    overlay.hidden = true;
    openBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('sb-no-scroll');
  };

  openBtn.addEventListener('click', openDrawer);
  overlay.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDrawer(); });
  sidebar.querySelectorAll('a.sb-link').forEach((a) => {
    a.addEventListener('click', () => { if (isDrawer()) closeDrawer(); });
  });

  // ----- Toggle button: collapse on desktop, close the drawer on tablet/phone -----
  toggleBtn.addEventListener('click', () => {
    if (isDrawer()) closeDrawer();
    else sidebar.classList.toggle('collapsed');
  });

  // ----- Dropdowns -----
  sidebar.querySelectorAll('.sb-sub-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!isDrawer()) sidebar.classList.remove('collapsed');
      const open = btn.closest('.sb-has-sub').classList.toggle('open');
      btn.setAttribute('aria-expanded', open);
    });
  });

  // ----- Reset when the screen size changes -----
  drawerMq.addEventListener('change', () => {
    closeDrawer();
    sidebar.classList.remove('collapsed');
  });
})();
