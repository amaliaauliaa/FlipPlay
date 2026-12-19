/*
 * FlipPlay frontend core: konfigurasi, sesi (token JWT), pembungkus fetch, dan helper UI.
 * Dimuat di semua halaman, SETELAH js/config.js.
 *
 * Catatan keamanan: konten dari API (judul, genre, nama) SELALU dirender lewat
 * textContent / el() di bawah, tidak pernah lewat innerHTML, supaya token di localStorage
 * tidak bisa dicuri lewat XSS.
 */
(function () {
  'use strict';

  // Satu-satunya tempat alamat API disimpan (nilainya berasal dari js/config.js)
  const API_BASE_URL = String(
    (window.APP_CONFIG && window.APP_CONFIG.API_BASE_URL) || 'http://127.0.0.1:8000/api'
  ).replace(/\/+$/, '');

  const TOKEN_KEY = 'flipplay_token';
  const USER_KEY = 'flipplay_user';

  // ---------------------------------------------------------------
  // Sesi: token JWT + data user disimpan di localStorage
  // ---------------------------------------------------------------

  function getToken() {
    try { return window.localStorage.getItem(TOKEN_KEY); } catch (e) { return null; }
  }

  function getUser() {
    try { return JSON.parse(window.localStorage.getItem(USER_KEY) || 'null'); } catch (e) { return null; }
  }

  function isLoggedIn() {
    return Boolean(getToken() && getUser());
  }

  function setSession(token, user) {
    window.localStorage.setItem(TOKEN_KEY, token);
    window.localStorage.setItem(USER_KEY, JSON.stringify(user));
  }

  function saveUser(user) {
    window.localStorage.setItem(USER_KEY, JSON.stringify(user));
  }

  function clearSession() {
    try {
      window.localStorage.removeItem(TOKEN_KEY);
      window.localStorage.removeItem(USER_KEY);
    } catch (e) { /* abaikan */ }
  }

  // Semua perpindahan halaman lewat sini (satu titik, mudah diuji)
  function goTo(url) {
    if (typeof window.__navigate === 'function') {
      window.__navigate(url);
      return;
    }
    window.location.href = url;
  }

  // ---------------------------------------------------------------
  // Pembungkus fetch
  // ---------------------------------------------------------------

  /**
   * apiFetch('/media', { query: { search: 'titan' } })
   * apiFetch('/auth/login', { method: 'POST', body: { email, password } })
   * apiFetch('/studio/media', { method: 'POST', body: formData, auth: true })
   *
   * options:
   *   method     GET (default) | POST | PATCH | DELETE
   *   body       objek biasa -> JSON, FormData -> dikirim apa adanya (multipart)
   *   auth       true = tempelkan header Authorization: Bearer <token>
   *   query      objek query string (nilai kosong diabaikan)
   *   ignore401  true = jangan otomatis logout/redirect saat 401
   *
   * Mengembalikan { ok, status, data }. Melempar Error kalau server tidak terjangkau.
   */
  async function apiFetch(path, options = {}) {
    const { method = 'GET', body, auth = false, query, ignore401 = false } = options;

    const headers = { Accept: 'application/json' };
    const token = getToken();
    if (auth && token) headers.Authorization = `Bearer ${token}`;

    let payload;
    if (body instanceof window.FormData) {
      payload = body; // JANGAN set Content-Type manual: browser menambahkan boundary multipart
    } else if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
      payload = JSON.stringify(body);
    }

    let url = API_BASE_URL + path;
    if (query) {
      const params = new URLSearchParams();
      Object.entries(query).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') params.set(key, String(value));
      });
      const qs = params.toString();
      if (qs) url += `?${qs}`;
    }

    let response;
    try {
      response = await fetch(url, { method, headers, body: payload });
    } catch (e) {
      const error = new Error(
        'Cannot reach the server. Check your connection, the API address, or the CORS settings.'
      );
      error.network = true;
      throw error;
    }

    let data = null;
    try { data = await response.json(); } catch (e) { data = null; }

    // Token kedaluwarsa / sudah di-logout / tidak ada: bersihkan sesi lalu ke halaman login
    if (response.status === 401 && auth && !ignore401) {
      clearSession();
      goTo('login.html?expired=1');
    }

    return { ok: response.ok, status: response.status, data };
  }

  function describeError(result) {
    const message = result && result.data && result.data.message;
    switch (result && result.status) {
      case 401: return 'Your session has expired. Please log in again.';
      case 403: return message || 'You do not have permission to do this.';
      case 404: return message || 'The requested data was not found.';
      case 409: return message || 'This conflicts with existing data.';
      case 422: return 'Please fix the highlighted fields.';
      case 429: return 'Too many requests. Please wait a moment and try again.';
      default:
        return result && result.status >= 500
          ? 'A server error occurred. Please try again later.'
          : (message || 'Something went wrong.');
    }
  }

  // ---------------------------------------------------------------
  // Helper form: error per field (422), tombol loading
  // ---------------------------------------------------------------

  function clearFieldErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((node) => { node.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach((node) => node.removeAttribute('aria-invalid'));
  }

  // errors = { title: ['The media title must be filled in'], 'genres.0': [...] }
  // Mengembalikan daftar pesan yang tidak punya tempat di form.
  function showFieldErrors(form, errors) {
    const unmatched = [];
    Object.entries(errors || {}).forEach(([key, messages]) => {
      const field = key.split('.')[0];
      const target = form.querySelector(`[data-error-for="${field}"]`);
      if (!target) {
        unmatched.push(messages[0]);
        return;
      }
      if (!target.textContent) target.textContent = messages[0];
      const input = form.querySelector(`[name="${field}"]`);
      if (input) input.setAttribute('aria-invalid', 'true');
    });
    return unmatched;
  }

  function setBusy(button, busy, busyText) {
    if (!button) return;
    if (busy) {
      button.dataset.label = button.textContent;
      button.disabled = true;
      if (busyText) button.textContent = busyText;
    } else {
      button.disabled = false;
      if (button.dataset.label) button.textContent = button.dataset.label;
    }
  }

  // ---------------------------------------------------------------
  // Helper DOM (aman dari XSS: tidak memakai innerHTML)
  // ---------------------------------------------------------------

  function el(tag, props, ...children) {
    const node = document.createElement(tag);
    Object.entries(props || {}).forEach(([key, value]) => {
      if (value === undefined || value === null || value === false) return;
      if (key === 'class') node.className = value;
      else if (key === 'text') node.textContent = value;
      else if (key === 'dataset') Object.assign(node.dataset, value);
      else if (key.startsWith('on') && typeof value === 'function') node.addEventListener(key.slice(2), value);
      else node.setAttribute(key, value === true ? '' : String(value));
    });
    children.flat().forEach((child) => {
      if (child === null || child === undefined || child === false) return;
      node.append(child.nodeType ? child : document.createTextNode(String(child)));
    });
    return node;
  }

  // Hanya izinkan URL http/https untuk src/href yang berasal dari API
  function safeUrl(value) {
    return typeof value === 'string' && /^https?:\/\//i.test(value) ? value : '';
  }

  const BANNER_STYLES = {
    error: 'border-red-500/40 bg-red-500/10 text-red-300',
    success: 'border-green-500/40 bg-green-500/10 text-green-300',
    info: 'border-sky-500/40 bg-sky-500/10 text-sky-300',
  };

  function showBanner(container, type, text) {
    container.className = `mt-4 rounded-lg border p-3 text-sm ${BANNER_STYLES[type] || BANNER_STYLES.info}`;
    container.textContent = text;
  }

  function hideBanner(container) {
    container.className = 'hidden';
    container.textContent = '';
  }

  const TOAST_STYLES = {
    error: 'border-red-500/60 text-red-300',
    success: 'border-green-500/60 text-green-300',
    info: 'border-sky-500/60 text-sky-300',
  };

  function toast(type, text) {
    const host = document.getElementById('toast');
    if (!host) return;
    const item = el('div', {
      class: `theme-surface rounded-lg border p-3 text-sm shadow-lg ${TOAST_STYLES[type] || TOAST_STYLES.info}`,
      role: 'status',
      text,
    });
    host.append(item);
    setTimeout(() => item.remove(), 4000);
  }

  // ---------------------------------------------------------------
  // Logout & verifikasi sesi
  // ---------------------------------------------------------------

  // Panggil endpoint logout (token masuk blacklist di server), BARU hapus token lokal.
  async function logout(button) {
    setBusy(button, true, 'Logging out...');
    try {
      await apiFetch('/auth/logout', { method: 'POST', auth: true, ignore401: true });
    } catch (e) {
      // server tidak terjangkau: tetap hapus token lokal
    }
    clearSession();
    goTo('login.html?loggedout=1');
  }

  // Ambil data user terbaru dari server (role bisa berubah, token bisa kedaluwarsa).
  async function refreshUser() {
    if (!getToken()) {
      clearSession();
      return null;
    }
    try {
      const result = await apiFetch('/auth/me', { auth: true, ignore401: true });
      if (result.ok && result.data && result.data.data) {
        saveUser(result.data.data);
        return result.data.data;
      }
      if (result.status === 401) clearSession();
    } catch (e) {
      // offline: pakai data yang tersimpan
    }
    return getUser();
  }

  window.FlipPlay = {
    API_BASE_URL,
    getToken, getUser, isLoggedIn, setSession, saveUser, clearSession, goTo,
    apiFetch, describeError,
    clearFieldErrors, showFieldErrors, setBusy,
    el, safeUrl, showBanner, hideBanner, toast,
    logout, refreshUser,
  };
})();