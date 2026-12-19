/* Halaman login: kirim kredensial, simpan token JWT, arahkan ke halaman berikutnya. */
(function () {
  'use strict';

  const F = window.FlipPlay;
  const form = document.getElementById('login-form');
  const banner = document.getElementById('form-message');
  const submitBtn = document.getElementById('submit-btn');
  const params = new URLSearchParams(window.location.search);

  // Sudah login? Tidak perlu di halaman ini.
  if (F.isLoggedIn()) {
    F.goTo('catalog.html');
  }

  if (params.get('registered')) {
    F.showBanner(banner, 'success', 'Registration successful. Please log in.');
  } else if (params.get('expired')) {
    F.showBanner(banner, 'error', 'Your session has expired or is no longer valid. Please log in again.');
  } else if (params.get('loggedout')) {
    F.showBanner(banner, 'info', 'You have been logged out.');
  } else if (params.get('next')) {
    F.showBanner(banner, 'info', 'Please log in to continue.');
  }

  // Hanya terima nama file .html di folder yang sama (mencegah open redirect)
  function nextPage() {
    const next = params.get('next');
    return next && /^[a-z0-9_-]+\.html$/i.test(next) ? next : 'catalog.html';
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    F.clearFieldErrors(form);
    F.hideBanner(banner);
    F.setBusy(submitBtn, true, 'Logging in...');

    try {
      const result = await F.apiFetch('/auth/login', {
        method: 'POST',
        body: {
          email: form.elements.email.value.trim(),
          password: form.elements.password.value,
        },
      });

      if (result.status === 422) {
        F.showFieldErrors(form, result.data && result.data.errors);
        return;
      }
      if (result.status === 401) {
        F.showBanner(banner, 'error', 'Incorrect email or password.');
        return;
      }
      if (!result.ok) {
        F.showBanner(banner, 'error', F.describeError(result));
        return;
      }

      // Simpan token JWT + data user (termasuk role), lalu lanjut
      const { access_token: token, user } = result.data.data;
      F.setSession(token, user);
      F.goTo(nextPage());
    } catch (error) {
      F.showBanner(banner, 'error', error.message);
    } finally {
      F.setBusy(submitBtn, false);
    }
  });
})();