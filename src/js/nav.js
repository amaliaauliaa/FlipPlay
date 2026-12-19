/*
 * Navbar dinamis berdasarkan status login dan role.
 * Menu "Creator Studio" HANYA dibuat untuk user ber-role creator (tidak sekadar disembunyikan).
 * Memerlukan <ul id="nav-links"> dan <div id="nav-auth"> di halaman.
 */
(function () {
  'use strict';

  const F = window.FlipPlay;
  const { el } = F;

  function currentPage() {
    return window.location.pathname.split('/').pop() || 'index.html';
  }

  function highlightActiveLink() {
    document.querySelectorAll('#nav-links a').forEach((link) => {
      if (link.getAttribute('href') === currentPage()) {
        link.setAttribute('aria-current', 'page');
        link.classList.remove('hover:opacity-70');
        link.classList.add('theme-primary', 'font-semibold');
      }
    });
  }

  function renderNav() {
    const links = document.getElementById('nav-links');
    const auth = document.getElementById('nav-auth');
    if (!links || !auth) return;

    links.querySelectorAll('[data-dynamic]').forEach((node) => node.remove());
    auth.replaceChildren();

    const user = F.getUser();

    // Role-based UI: menu Creator Studio hanya ada untuk creator
    if (user && user.role === 'creator') {
      links.append(
        el('li', { dataset: { dynamic: '1' } },
          el('a', { href: 'studio.html', class: 'hover:opacity-70', text: 'Creator Studio' }))
      );
    }

    if (user) {
      auth.append(
        el('span', { class: 'theme-muted', text: `Hi, ${user.name}` }),
        el('span', {
          class: 'rounded-full border theme-border px-2 py-0.5 text-xs uppercase tracking-wide',
          text: user.role,
        }),
        el('button', {
          type: 'button',
          id: 'logout-btn',
          class: 'cursor-pointer rounded-full border theme-border px-4 py-2 font-semibold hover:opacity-70',
          text: 'Logout',
          onclick: (event) => F.logout(event.currentTarget),
        })
      );
    } else {
      auth.append(
        el('a', { href: 'login.html', class: 'hover:opacity-70', text: 'Login' }),
        el('a', {
          href: 'register.html',
          class: 'rounded-full theme-primary-bg theme-on-primary px-4 py-2 font-semibold transition-colors duration-200',
          text: 'Register',
        })
      );
    }

    highlightActiveLink();
  }

  renderNav(); // langsung, dari data tersimpan

  // Lalu verifikasi ke server (role terbaru / token kedaluwarsa). Halaman lain menunggu ini.
  F.renderNav = renderNav;
  F.sessionReady = F.refreshUser().then((user) => {
    renderNav();
    return user;
  });
})();