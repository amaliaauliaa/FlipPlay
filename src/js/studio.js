/*
 * Creator Studio: tambah / ubah / hapus media + upload cover memakai FormData.
 * Role-based UI: isi studio hanya ditampilkan setelah server memastikan role = creator.
 * (Server tetap menolak dengan 403 kalau ada yang menembak endpoint /studio langsung.)
 */
(function () {
  'use strict';

  const F = window.FlipPlay;
  const { el } = F;

  const guard = document.getElementById('studio-guard');
  const denied = document.getElementById('studio-denied');
  const content = document.getElementById('studio-content');
  const form = document.getElementById('media-form');
  const banner = document.getElementById('form-message');
  const submitBtn = document.getElementById('submit-btn');
  const cancelBtn = document.getElementById('cancel-edit');
  const heading = document.getElementById('form-heading');
  const posterInput = document.getElementById('poster');
  const posterHint = document.getElementById('poster-hint');
  const posterPreview = document.getElementById('poster-preview');
  const resultBox = document.getElementById('upload-result');
  const list = document.getElementById('studio-list');
  const pagination = document.getElementById('studio-pagination');

  const state = { page: 1, editingId: null };
  let previewUrl = null;

  const SMALL_BTN =
    'cursor-pointer rounded-lg border theme-border px-3 py-1.5 text-sm font-semibold hover:opacity-70 disabled:cursor-not-allowed disabled:opacity-60';
  const PAGE_BTN =
    'cursor-pointer rounded-lg border theme-border px-4 py-2 text-sm font-semibold hover:opacity-70 disabled:cursor-not-allowed disabled:opacity-40';

  // ---------------------------------------------------------------
  // Akses: belum login -> login; bukan creator -> ditolak
  // ---------------------------------------------------------------

  async function init() {
    const user = await F.sessionReady; // sudah diverifikasi ke /auth/me oleh nav.js

    if (!user) {
      F.goTo('login.html?next=studio.html');
      return;
    }

    guard.classList.add('hidden');

    if (user.role !== 'creator') {
      denied.classList.remove('hidden');
      return;
    }

    content.classList.remove('hidden');
    loadList();
  }

  // ---------------------------------------------------------------
  // Form: FormData, create & edit
  // ---------------------------------------------------------------

  function buildFormData() {
    const fd = new FormData(form);

    // genres: "Action, Drama" -> genres[]=Action & genres[]=Drama
    const genres = String(fd.get('genres') || '').split(',').map((g) => g.trim()).filter(Boolean);
    fd.delete('genres');
    genres.forEach((genre) => fd.append('genres[]', genre));

    // field opsional yang kosong tidak perlu dikirim
    ['score', 'creator'].forEach((key) => {
      if (String(fd.get(key) || '').trim() === '') fd.delete(key);
    });

    // tidak ada file dipilih -> jangan kirim field poster (saat edit, cover lama tetap dipakai)
    const file = fd.get('poster');
    if (!file || !file.size) fd.delete('poster');

    return fd;
  }

  function updateSubmitLabel() {
    submitBtn.textContent = state.editingId ? 'Save changes' : 'Add to catalog';
  }

  function clearPreview() {
    if (previewUrl && window.URL && URL.revokeObjectURL) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    posterPreview.removeAttribute('src');
    posterPreview.classList.add('hidden');
  }

  function resetForm() {
    form.reset();
    F.clearFieldErrors(form);
    state.editingId = null;
    heading.textContent = 'Add new media';
    posterHint.classList.add('hidden');
    cancelBtn.classList.add('hidden');
    clearPreview();
    updateSubmitLabel();
  }

  function startEdit(media) {
    resetForm();
    F.hideBanner(banner);
    resultBox.replaceChildren();

    state.editingId = media.id;
    form.elements.title.value = media.title || '';
    form.elements.type.value = media.type || 'anime';
    form.elements.genres.value = (media.genres || []).join(', ');
    form.elements.score.value = media.score === null || media.score === undefined ? '' : media.score;
    form.elements.total_units.value = media.total_units || '';
    form.elements.creator.value = media.creator || '';

    heading.textContent = `Edit: ${media.title}`;
    posterHint.classList.remove('hidden');
    cancelBtn.classList.remove('hidden');
    updateSubmitLabel();

    if (typeof form.scrollIntoView === 'function') form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  posterInput.addEventListener('change', () => {
    clearPreview();
    const file = posterInput.files && posterInput.files[0];
    if (file && window.URL && URL.createObjectURL) {
      previewUrl = URL.createObjectURL(file);
      posterPreview.src = previewUrl;
      posterPreview.classList.remove('hidden');
    }
  });

  cancelBtn.addEventListener('click', () => {
    resetForm();
    F.hideBanner(banner);
  });

  // Tampilkan hasil upload: gambar + tautan URL dari API
  function showUploaded(media) {
    resultBox.replaceChildren();
    const url = F.safeUrl(media.poster_url);
    if (!url) return;

    resultBox.append(
      el('div', { class: 'mt-4 flex items-center gap-4 rounded-lg border theme-border theme-surface p-3' },
        el('img', { src: url, alt: `${media.title} cover`, class: 'h-24 w-16 rounded object-cover' }),
        el('div', { class: 'min-w-0 text-sm' },
          el('p', { class: 'font-semibold', text: 'Cover uploaded' }),
          el('a', {
            href: url,
            target: '_blank',
            rel: 'noopener',
            class: 'theme-primary break-all underline',
            text: url,
          })))
    );
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    F.clearFieldErrors(form);
    F.hideBanner(banner);
    resultBox.replaceChildren();

    const editing = state.editingId;
    const fd = buildFormData();
    F.setBusy(submitBtn, true, editing ? 'Saving...' : 'Uploading...');

    try {
      let path = '/studio/media';
      if (editing) {
        // PHP tidak membaca multipart pada PATCH asli -> kirim POST + _method=PATCH (method spoofing)
        path = `/studio/media/${editing}`;
        fd.append('_method', 'PATCH');
      }

      const result = await F.apiFetch(path, { method: 'POST', body: fd, auth: true });

      if (result.status === 422) {
        const unmatched = F.showFieldErrors(form, result.data && result.data.errors);
        F.showBanner(banner, 'error', unmatched.length ? unmatched.join(' ') : 'Please fix the highlighted fields.');
        return;
      }
      if (result.status === 403) {
        F.showBanner(banner, 'error', 'You do not have permission to use Creator Studio.');
        return;
      }
      if (!result.ok) {
        if (result.status !== 401) F.showBanner(banner, 'error', F.describeError(result));
        return;
      }

      const media = result.data.data;
      F.showBanner(
        banner,
        'success',
        editing ? `"${media.title}" was updated.` : `"${media.title}" was added. It now appears on the catalog.`
      );
      showUploaded(media);
      resetForm();
      state.page = 1;
      loadList();
    } catch (error) {
      F.showBanner(banner, 'error', error.message);
    } finally {
      F.setBusy(submitBtn, false);
      updateSubmitLabel();
    }
  });

  // ---------------------------------------------------------------
  // Daftar media
  // ---------------------------------------------------------------

  async function loadList() {
    pagination.replaceChildren();
    list.replaceChildren(
      el('div', { class: 'flex items-center gap-3 py-6', role: 'status' },
        el('div', { class: 'h-6 w-6 animate-spin rounded-full border-2 theme-border border-t-transparent' }),
        el('p', { class: 'theme-muted', text: 'Loading titles...' }))
    );

    try {
      const result = await F.apiFetch('/studio/media', { auth: true, query: { page: state.page } });

      if (result.status === 403) {
        content.classList.add('hidden');
        denied.classList.remove('hidden');
        return;
      }
      if (!result.ok) {
        if (result.status === 401) return; // apiFetch sudah mengarahkan ke login
        showListError(F.describeError(result));
        return;
      }

      renderList(result.data.data, result.data.meta);
    } catch (error) {
      showListError(error.message);
    }
  }

  function showListError(message) {
    list.replaceChildren(
      el('div', { class: 'py-6', role: 'alert' },
        el('p', { class: 'font-semibold', text: "Couldn't load the titles." }),
        el('p', { class: 'theme-muted mt-1 text-sm', text: message }),
        el('button', {
          type: 'button',
          class: 'theme-primary-bg theme-on-primary mt-3 cursor-pointer rounded-lg px-4 py-2 font-semibold',
          text: 'Try again',
          onclick: loadList,
        }))
    );
  }

  function thumb(media) {
    const url = F.safeUrl(media.poster_url);
    if (url) return el('img', { src: url, alt: `${media.title} cover`, class: 'h-16 w-12 shrink-0 rounded object-cover' });
    return el('div', {
      class: 'theme-surface-soft flex h-16 w-12 shrink-0 items-center justify-center rounded text-xl font-bold text-black/40',
      text: String(media.title || '?').charAt(0).toUpperCase(),
    });
  }

  function renderList(items, meta) {
    if (!items.length && state.page > 1 && meta) {
      state.page = Math.max(1, meta.last_page);
      loadList();
      return;
    }

    if (!items.length) {
      list.replaceChildren(el('p', { class: 'theme-muted py-6', text: 'No titles yet. Add the first one with the form.' }));
      return;
    }

    list.replaceChildren(...items.map((media) =>
      el('div', { class: 'flex items-center gap-4 rounded-xl border theme-border theme-surface p-3' },
        thumb(media),
        el('div', { class: 'min-w-0 flex-1' },
          el('p', { class: 'truncate font-semibold', text: media.title }),
          el('p', { class: 'theme-muted text-xs', text: `${media.type_label} · ${media.total_units} ${media.unit_name}` })),
        el('div', { class: 'flex shrink-0 gap-2' },
          el('button', { type: 'button', class: SMALL_BTN, text: 'Edit', onclick: () => startEdit(media) }),
          el('button', {
            type: 'button',
            class: `${SMALL_BTN} text-red-300`,
            text: 'Delete',
            onclick: (event) => removeMedia(media, event.currentTarget),
          })))
    ));

    if (meta && meta.last_page > 1) {
      pagination.append(
        el('button', {
          type: 'button', class: PAGE_BTN, text: 'Previous', disabled: meta.current_page <= 1,
          onclick: () => { state.page = meta.current_page - 1; loadList(); },
        }),
        el('span', { class: 'theme-muted text-sm', text: `Page ${meta.current_page} of ${meta.last_page}` }),
        el('button', {
          type: 'button', class: PAGE_BTN, text: 'Next', disabled: meta.current_page >= meta.last_page,
          onclick: () => { state.page = meta.current_page + 1; loadList(); },
        })
      );
    }
  }

  async function removeMedia(media, button) {
    if (!window.confirm(`Delete "${media.title}"? This cannot be undone.`)) return;

    F.setBusy(button, true, 'Deleting...');
    try {
      const result = await F.apiFetch(`/studio/media/${media.id}`, { method: 'DELETE', auth: true });

      if (!result.ok) {
        if (result.status !== 401) F.toast('error', F.describeError(result));
        return;
      }

      F.toast('success', `"${media.title}" was deleted.`);
      if (state.editingId === media.id) resetForm();
      loadList();
    } catch (error) {
      F.toast('error', error.message);
    } finally {
      F.setBusy(button, false);
    }
  }

  init();
})();