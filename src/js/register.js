/* Halaman register: kirim data akun baru, tampilkan error 422 per field. */
(function () {
  'use strict';

  const F = window.FlipPlay;
  const form = document.getElementById('register-form');
  const banner = document.getElementById('form-message');
  const submitBtn = document.getElementById('submit-btn');

  if (F.isLoggedIn()) {
    F.goTo('catalog.html');
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    F.clearFieldErrors(form);
    F.hideBanner(banner);
    F.setBusy(submitBtn, true, 'Creating account...');

    try {
      const result = await F.apiFetch('/auth/register', {
        method: 'POST',
        body: {
          name: form.elements.name.value.trim(),
          email: form.elements.email.value.trim(),
          password: form.elements.password.value,
          role: form.elements.role.value,
        },
      });

      if (result.status === 422) {
        const unmatched = F.showFieldErrors(form, result.data && result.data.errors);
        F.showBanner(banner, 'error', unmatched.length ? unmatched.join(' ') : 'Please fix the highlighted fields.');
        return;
      }
      if (!result.ok) {
        F.showBanner(banner, 'error', F.describeError(result));
        return;
      }

      F.goTo('login.html?registered=1');
    } catch (error) {
      F.showBanner(banner, 'error', error.message);
    } finally {
      F.setBusy(submitBtn, false);
    }
  });
})();