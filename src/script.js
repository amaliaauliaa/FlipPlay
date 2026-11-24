const KITSU_URL = "https://kitsu.io/api/edge";
const TVMAZE_URL = "https://api.tvmaze.com/singlesearch/shows";

const typeLabels = {
  anime: "Anime",
  manga: "Manga",
  drama: "Drama",
  novel: "Light Novel",
};

const kitsuSources = [
  { type: "anime", path: "anime", filter: {}, offsets: [0, 20], countField: "episodeCount", unit: "eps" },
  { type: "manga", path: "manga", filter: { "filter[subtype]": "manga" }, offsets: [0, 20], countField: "chapterCount", unit: "chapters" },
  { type: "novel", path: "manga", filter: { "filter[subtype]": "novel" }, offsets: [0], countField: "volumeCount", unit: "volumes" },
];

const dramaTitles = [
  "Squid Game",
  "Crash Landing on You",
  "Itaewon Class",
  "Reply 1988",
  "Hospital Playlist",
  "My Mister",
  "Alice in Borderland",
  "Vincenzo",
  "Extraordinary Attorney Woo",
  "All of Us Are Dead",
  "Business Proposal",
  "Sweet Home",
  "The Glory",
  "Our Beloved Summer",
  "The Penthouse",
];

const bingeLimit = { anime: 24, manga: 50, drama: 16, novel: 5 };

const searchInput = document.getElementById("search");
const typeButtons = document.querySelectorAll(".type-btn");
const auraButtons = document.querySelectorAll(".aura-btn");
const statusBox = document.getElementById("status");
const grid = document.getElementById("vibe-grid");
const resultCount = document.getElementById("result-count");

let allItems = [];
let searchText = "";
let activeType = "all";
let activeAura = "all";
let loadWarning = "";

const auras = {
  all: () => true,
  energy: (item) => item.genres.some((g) => ["Action", "Adventure", "Sports"].includes(g)),
  melancholy: (item) => item.genres.some((g) => ["Drama", "Slice of Life", "Tragedy"].includes(g)),
  binge: (item) => item.length >= bingeLimit[item.type],
  mind: (item) => item.genres.some((g) => ["Mystery", "Psychological", "Thriller", "Horror", "Science Fiction", "Science-Fiction"].includes(g)),
};

async function fetchKitsuPage(source, offset) {
  const params = new URLSearchParams({
    "page[limit]": 20,
    "page[offset]": offset,
    sort: "popularityRank",
    include: "categories",
    "fields[categories]": "title",
    ...source.filter,
  });

  const response = await fetch(`${KITSU_URL}/${source.path}?${params}`);
  if (!response.ok) {
    throw new Error(`Kitsu request failed (${response.status})`);
  }

  const json = await response.json();

  const categoryNames = {};
  (json.included ?? []).forEach((item) => {
    categoryNames[item.id] = item.attributes.title;
  });

  return json.data.map((item) => {
    const attr = item.attributes;
    const categories = item.relationships.categories?.data ?? [];

    return {
      id: `${source.type}-${item.id}`,
      type: source.type,
      title: attr.canonicalTitle,
      image: attr.posterImage?.medium ?? attr.posterImage?.small ?? "",
      score: attr.averageRating ? (Number(attr.averageRating) / 10).toFixed(1) : "N/A",
      length: attr[source.countField] ?? 0,
      unit: source.unit,
      genres: categories.map((c) => categoryNames[c.id]),
    };
  });
}

async function fetchDrama(title) {
  const url = `${TVMAZE_URL}?q=${encodeURIComponent(title)}&embed=episodes`;
  const response = await fetch(url);

  if (response.status === 404) return [];
  if (!response.ok) {
    throw new Error(`TVmaze request failed (${response.status})`);
  }

  const show = await response.json();

  return [
    {
      id: `drama-${show.id}`,
      type: "drama",
      title: show.name,
      image: show.image?.medium ?? "",
      score: show.rating?.average ?? "N/A",
      length: show._embedded?.episodes?.length ?? 0,
      unit: "eps",
      genres: show.genres ?? [],
    },
  ];
}

async function loadTitles() {
  showLoading();

  const requests = [
    ...kitsuSources.flatMap((source) => source.offsets.map((offset) => fetchKitsuPage(source, offset))),
    ...dramaTitles.map(fetchDrama),
  ];
  const results = await Promise.allSettled(requests);

  const succeeded = results.filter((r) => r.status === "fulfilled");
  const failed = results.filter((r) => r.status === "rejected");

  if (succeeded.length === 0) {
    showError(failed[0].reason.message);
    return;
  }

  loadWarning = failed.length > 0 ? "Some titles couldn't be loaded. " : "";

  allItems = succeeded
    .flatMap((r) => r.value)
    .sort((a, b) => numericScore(b.score) - numericScore(a.score));

  hideStatus();
  applyFilters();
}

function numericScore(score) {
  return score === "N/A" ? 0 : Number(score);
}

function applyFilters() {
  const keyword = searchText.trim().toLowerCase();

  const filtered = allItems.filter(
    (item) =>
      (activeType === "all" || item.type === activeType) &&
      item.title.toLowerCase().includes(keyword) &&
      auras[activeAura](item)
  );

  renderCards(filtered);
}

function renderCards(list) {
  resultCount.textContent = `${loadWarning}Showing ${list.length} of ${allItems.length} titles`;

  if (list.length === 0) {
    grid.innerHTML = `<p class="theme-muted col-span-full py-10 text-center">No titles match your vibe. Try another search, type or aura.</p>`;
    return;
  }

  grid.innerHTML = list.map(createCard).join("");
}

function createCard(item) {
  const genres = item.genres.slice(0, 2).join(" · ");
  const length = item.length ? ` · ${item.length} ${item.unit}` : "";

  const poster = item.image
    ? `<img src="${item.image}" alt="${escapeHtml(item.title)}" loading="lazy" class="aspect-3/4 w-full object-cover">`
    : `<div class="theme-surface-soft aspect-3/4 w-full"></div>`;

  return `
    <article class="overflow-hidden rounded-xl border theme-border theme-surface">
      <div class="relative">
        ${poster}
        <span class="absolute left-2 top-2 rounded-full bg-black/60 px-2 py-1 text-xs text-white">
          ${typeLabels[item.type]}
        </span>
      </div>
      <div class="p-4">
        <h3 class="line-clamp-2 font-semibold">${escapeHtml(item.title)}</h3>
        <p class="theme-muted mt-1 text-sm">★ ${item.score}${length}</p>
        <p class="theme-muted mt-1 text-xs">${genres}</p>
      </div>
    </article>
  `;
}

function escapeHtml(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function showLoading() {
  grid.innerHTML = "";
  resultCount.textContent = "";
  statusBox.classList.remove("hidden");
  statusBox.innerHTML = `
    <div class="flex items-center justify-center gap-3 py-10">
      <div class="h-6 w-6 animate-spin rounded-full border-2 theme-border border-t-transparent"></div>
      <p class="theme-muted">Loading titles...</p>
    </div>
  `;
}

function showError(message) {
  resultCount.textContent = "";
  statusBox.classList.remove("hidden");
  statusBox.innerHTML = `
    <div class="py-10 text-center">
      <p class="font-semibold">Couldn't load the titles.</p>
      <p class="theme-muted mt-1 text-sm">${message}</p>
      <button id="retry" class="theme-primary-bg theme-on-primary mt-4 cursor-pointer rounded-lg px-5 py-2 font-semibold">
        Try again
      </button>
    </div>
  `;
}

function hideStatus() {
  statusBox.classList.add("hidden");
  statusBox.innerHTML = "";
}

function setPressed(buttons, activeButton) {
  buttons.forEach((btn) => btn.setAttribute("aria-pressed", btn === activeButton));
}

searchInput.addEventListener("input", (event) => {
  searchText = event.target.value;
  applyFilters();
});

typeButtons.forEach((button) => {
  button.addEventListener("click", () => {
    activeType = button.dataset.type;
    setPressed(typeButtons, button);
    applyFilters();
  });
});

auraButtons.forEach((button) => {
  button.addEventListener("click", () => {
    activeAura = button.dataset.aura;
    setPressed(auraButtons, button);
    applyFilters();
  });
});

statusBox.addEventListener("click", (event) => {
  if (event.target.id === "retry") {
    loadTitles();
  }
});

const typeFromUrl = new URLSearchParams(window.location.search).get("type");
const startButton = [...typeButtons].find((btn) => btn.dataset.type === typeFromUrl);
if (startButton) {
  activeType = typeFromUrl;
  setPressed(typeButtons, startButton);
}

loadTitles();