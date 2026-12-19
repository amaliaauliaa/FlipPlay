/* Landing page: ajakan mendaftar berubah sesuai status login dan role. */
(function () {
  'use strict';

  const F = window.FlipPlay;
  const guest = document.getElementById('cta-guest');
  const loggedIn = document.getElementById('cta-user');
  const text = document.getElementById('cta-user-text');
  const studio = document.getElementById('cta-studio');

  function render(user) {
    guest.classList.toggle('hidden', Boolean(user));
    loggedIn.classList.toggle('hidden', !user);
    if (user) {
      text.textContent = `Welcome back, ${user.name}! Jump into the catalog and keep going.`;
      studio.classList.toggle('hidden', user.role !== 'creator');
    }
  }

  render(F.getUser());                 // langsung, dari data tersimpan
  F.sessionReady.then(render);         // lalu setelah diverifikasi ke server
})();