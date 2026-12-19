/*
 * Halaman utama konten FlipPlay: katalog dari API (publik) + "My collection" (butuh login).
 * Semua proses fetch punya loading state dan pesan error.
 */
(function () {
  'use strict';

  const F = window.FlipPlay;
  const { el } = F;

  const grid = document.getElementById('grid');
  const status = document.getElementById('status');
  const resultCount = document.getElementById('result-count');
  const pagination = document.getElementById('pagination');
  const searchInput = document.getElementById('search');
  const sortSelect = document.getElementById('sort');
  const sortWrap = document.getElementById('sort-wrap');
  const typeButtons = document.querySelectorAll('.type-btn');
  const tabs = document.getElementById('tabs');

  const state = { mode: 'all', page: 1, search: '', type: '', sort: 'latest' };
  let user = null;
  let requestId = 0;

  // ID media yang sudah ada di koleksi user (supaya tombol berubah jadi "In collection")
  const collectionIds = new Set();
  let idsReady = Promise.resolve();

  const PRIMARY_BTN =
    'mt-3 w-full cursor-pointer rounded-lg theme-primary-bg theme-on-primary px-3 py-2 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60';
  const OUTLINE_BTN =
    'mt-3 w-full cursor-pointer rounded-lg border theme-border px-3 py-2 text-sm font-semibold hover:opacity-70 disabled:cursor-not-allowed disabled:opacity-60';
  const ADDED_BTN =
    'mt-3 w-full cursor-default rounded-lg border border-green-500/40 px-3 py-2 text-sm font-semibold text-green-300';
  const PAGE_BTN =
    'cursor-pointer rounded-lg border theme-border px-4 py-2 text-sm font-semibold hover:opacity-70 disabled:cursor-not-allowed disabled:opacity-40';

  // ---------------------------------------------------------------
  // Status: loading & error
  // ---------------------------------------------------------------

  function showLoading() {
    grid.replaceChildren();
    pagination.replaceChildren();
    resultCount.textContent = '';
    status.replaceChildren(
      el('div', { class: 'flex items-center justify-center gap-3 py-10', role: 'status' },
        el('div', { class: 'h-6 w-6 animate-spin rounded-full border-2 theme-border border-t-transparent' }),
        el('p', { class: 'theme-muted', text: 'Loading titles...' }))
    );
  }

  function showError(message) {
    grid.replaceChildren();
    pagination.replaceChildren();
    resultCount.textContent = '';
    status.replaceChildren(
      el('div', { class: 'py-10 text-center', role: 'alert' },
        el('p', { class: 'font-semibold', text: "Couldn't load the titles." }),
        el('p', { class: 'theme-muted mt-1 text-sm', text: message }),
        el('button', {
          type: 'button',
          class: 'theme-primary-bg theme-on-primary mt-4 cursor-pointer rounded-lg px-5 py-2 font-semibold',
          text: 'Try again',
          onclick: load,
        }))
    );
  }

  function hideStatus() {
    status.replaceChildren();
  }

  // ---------------------------------------------------------------
  // Ambil data
  // ---------------------------------------------------------------

  async function load() {
    const current = ++requestId;
    showLoading();

    try {
      let result;
      if (state.mode === 'mine') {
        // Rute terproteksi: apiFetch menempelkan Authorization: Bearer <token>
        result = await F.apiFetch(`/users/${user.id}/collection`, {
          auth: true,
          query: { search: state.search, type: state.type, page: state.page },
        });
      } else {
        // Rute publik: tanpa token
        result = await F.apiFetch('/media', {
          query: { search: state.search, type: state.type, sort: state.sort, page: state.page },
        });
      }

      await idsReady; // daftar ID koleksi dimuat paralel dengan katalog
      if (current !== requestId) return; // sudah ada request yang lebih baru
      if (!result.ok) {
        showError(F.describeError(result));
        return;
      }

      hideStatus();
      render(result.data.data, result.data.meta);
    } catch (error) {
      if (current === requestId) showError(error.message);
    }
  }

  // ---------------------------------------------------------------
  // Tampilan
  // ---------------------------------------------------------------

  function render(list, meta) {
    // halaman kosong karena item terakhir di halaman ini dihapus: mundur satu halaman
    if (!list.length && state.page > 1 && meta) {
      state.page = Math.max(1, meta.last_page);
      load();
      return;
    }

    const total = meta ? meta.total : list.length;
    resultCount.textContent = `Showing ${list.length} of ${total} titles`;

    if (!list.length) {
      grid.replaceChildren(
        el('p', {
          class: 'theme-muted col-span-full py-10 text-center',
          text: state.mode === 'mine'
            ? 'Your collection is empty. Add titles from the catalog.'
            : 'No titles match your search. Try another keyword or type.',
        })
      );
      pagination.replaceChildren();
      return;
    }

    grid.replaceChildren(...list.map(buildCard));
    renderPagination(meta);
  }

  function placeholder(media) {
    return el('div', {
      class: 'theme-surface-soft flex aspect-3/4 w-full items-center justify-center text-5xl font-bold text-black/40',
      text: String(media.title || '?').charAt(0).toUpperCase(),
    });
  }

  function buildCard(media) {
    const posterUrl = F.safeUrl(media.poster_url);
    const poster = posterUrl
      ? el('img', {
          src: posterUrl,
          alt: `${media.title} cover`,
          loading: 'lazy',
          class: 'aspect-3/4 w-full object-cover',
          onerror: (event) => event.currentTarget.replaceWith(placeholder(media)),
        })
      : placeholder(media);

    const info = [
      `★ ${media.score === null || media.score === undefined ? 'N/A' : media.score}`,
      `${media.total_units} ${media.unit_name}`,
    ].join(' · ');

    return el('article', { class: 'overflow-hidden rounded-xl border theme-border theme-surface' },
      el('div', { class: 'relative' },
        poster,
        el('span', {
          class: 'absolute left-2 top-2 rounded-full bg-black/60 px-2 py-1 text-xs text-white',
          text: media.type_label,
        })),
      el('div', { class: 'p-4' },
        el('h3', { class: 'line-clamp-2 font-semibold', text: media.title }),
        el('p', { class: 'theme-muted mt-1 text-sm', text: info }),
        media.creator ? el('p', { class: 'theme-muted mt-1 text-xs', text: media.creator }) : null,
        el('p', { class: 'theme-muted mt-1 text-xs', text: (media.genres || []).slice(0, 2).join(' · ') }),
        state.mode === 'mine' ? progressBlock(media) : null,
        actionButton(media))
    );
  }

  function progressBlock(media) {
    const total = Number(media.total_units) || 0;
    const done = Number(media.progress) || 0;
    const percent = total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0;
    return el('div', { class: 'mt-3' },
      el('p', { class: 'theme-muted text-xs', text: `Progress: ${done}/${total} ${media.unit_name} (${percent}%)` }),
      el('div', { class: 'mt-1 h-1.5 w-full rounded-full bg-white/10' },
        el('div', { class: 'theme-primary-bg h-1.5 rounded-full', style: `width: ${percent}%` })));
  }

  function actionButton(media) {
    if (state.mode === 'mine') {
      return el('button', {
        type: 'button',
        class: OUTLINE_BTN,
        text: 'Remove',
        onclick: (event) => removeFromCollection(media, event.currentTarget),
      });
    }
    if (!user) {
      return el('a', {
        href: 'login.html?next=catalog.html',
        class: `${OUTLINE_BTN} block text-center`,
        text: 'Login to add',
      });
    }
    if (collectionIds.has(media.id)) return inCollectionButton();
    return el('button', {
      type: 'button',
      class: PRIMARY_BTN,
      text: 'Add to collection',
      onclick: (event) => addToCollection(media, event.currentTarget),
    });
  }

  function inCollectionButton() {
    return el('button', {
      type: 'button',
      class: ADDED_BTN,
      text: '✓ In collection',
      disabled: true,
      'aria-label': 'Already in your collection',
    });
  }

  function renderPagination(meta) {
    pagination.replaceChildren();
    if (!meta || meta.last_page <= 1) return;

    pagination.append(
      el('button', {
        type: 'button', class: PAGE_BTN, text: 'Previous', disabled: meta.current_page <= 1,
        onclick: () => { state.page = meta.current_page - 1; load(); },
      }),
      el('span', { class: 'theme-muted text-sm', text: `Page ${meta.current_page} of ${meta.last_page}` }),
      el('button', {
        type: 'button', class: PAGE_BTN, text: 'Next', disabled: meta.current_page >= meta.last_page,
        onclick: () => { state.page = meta.current_page + 1; load(); },
      })
    );
  }

  // ---------------------------------------------------------------
  // Aksi terproteksi (butuh token)
  // ---------------------------------------------------------------

  async function addToCollection(media, button) {
    F.setBusy(button, true, 'Adding...');
    let inCollection = false;
    try {
      const result = await F.apiFetch(`/users/${user.id}/collection`, {
        method: 'POST',
        auth: true,
        body: { media_id: media.id },
      });

      if (result.status === 201) {
        F.toast('success', `"${media.title}" was added to your collection.`);
        inCollection = true;
      } else if (result.status === 409) {
        F.toast('info', `"${media.title}" is already in your collection.`);
        inCollection = true;
      } else if (result.status !== 401) {
        // 401: apiFetch sudah menghapus sesi dan mengarahkan ke halaman login
        F.toast('error', F.describeError(result));
      }
    } catch (error) {
      F.toast('error', error.message);
    } finally {
      if (inCollection) {
        collectionIds.add(media.id);
        button.replaceWith(inCollectionButton());
      } else {
        F.setBusy(button, false);
      }
    }
  }

  async function removeFromCollection(media, button) {
    if (!window.confirm(`Remove "${media.title}" from your collection?`)) return;

    F.setBusy(button, true, 'Removing...');
    try {
      const result = await F.apiFetch(`/users/${user.id}/collection/${media.id}`, {
        method: 'DELETE',
        auth: true,
      });

      if (result.ok) {
        collectionIds.delete(media.id);
        F.toast('success', `"${media.title}" was removed.`);
        load();
      } else if (result.status !== 401) {
        F.toast('error', F.describeError(result));
      }
    } catch (error) {
      F.toast('error', error.message);
    } finally {
      F.setBusy(button, false);
    }
  }

  // ---------------------------------------------------------------
  // Filter, tab, init
  // ---------------------------------------------------------------

  function renderTabs() {
    tabs.replaceChildren();
    if (!user) {
      tabs.classList.add('hidden');
      tabs.classList.remove('flex');
      return;
    }
    tabs.classList.remove('hidden');
    tabs.classList.add('flex');

    [['all', 'All titles'], ['mine', 'My collection']].forEach(([mode, label]) => {
      tabs.append(el('button', {
        type: 'button',
        'data-mode': mode,
        'aria-pressed': String(state.mode === mode),
        class: 'tab-btn aura-btn cursor-pointer rounded-full border theme-border px-4 py-2 text-sm font-semibold',
        text: label,
        onclick: () => switchMode(mode),
      }));
    });
  }

  function switchMode(mode) {
    state.mode = mode;
    state.page = 1;
    tabs.querySelectorAll('.tab-btn').forEach((btn) => {
      btn.setAttribute('aria-pressed', String(btn.dataset.mode === mode));
    });
    sortWrap.classList.toggle('hidden', mode === 'mine');
    load();
  }

  let searchTimer;
  searchInput.addEventListener('input', (event) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      state.search = event.target.value.trim();
      state.page = 1;
      load();
    }, 300);
  });

  typeButtons.forEach((button) => {
    button.addEventListener('click', () => {
      state.type = button.dataset.type === 'all' ? '' : button.dataset.type;
      state.page = 1;
      typeButtons.forEach((btn) => btn.setAttribute('aria-pressed', String(btn === button)));
      load();
    });
  });

  sortSelect.addEventListener('change', (event) => {
    state.sort = event.target.value;
    state.page = 1;
    load();
  });

  // Ambil semua ID media di koleksi user (semua halaman) untuk menandai tombol
  async function loadCollectionIds() {
    collectionIds.clear();
    if (!user) return;
    try {
      let page = 1;
      let lastPage = 1;
      do {
        const result = await F.apiFetch(`/users/${user.id}/collection`, { auth: true, query: { page } });
        if (!result.ok) break;
        result.data.data.forEach((item) => collectionIds.add(item.id));
        lastPage = (result.data.meta && result.data.meta.last_page) || 1;
        page += 1;
      } while (page <= lastPage && page <= 50);
    } catch (error) {
      // dibiarkan: tombol tetap "Add", server menolak duplikat dengan 409
    }
  }

  async function init() {
    user = await F.sessionReady; // role/token diverifikasi ke server dulu
    renderTabs();
    idsReady = loadCollectionIds();
    load();
  }

  init();
})();