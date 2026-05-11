import { fetchCategories, fetchPostBySlug, fetchPosts } from "./api.js";

const content = document.getElementById("content");
const navButtons = [...document.querySelectorAll("nav button")];
const state = {
  tab: "home",
  posts: [],
  categories: [],
  bookmarks: JSON.parse(localStorage.getItem("news_bookmarks") || "[]"),
  preferredCategories: JSON.parse(localStorage.getItem("news_pref_categories") || "[]"),
  theme: localStorage.getItem("news_theme") || "system",
  page: 1,
  loading: false,
};

function applyTheme() {
  const dark = state.theme === "dark" || (state.theme === "system" && window.matchMedia("(prefers-color-scheme: dark)").matches);
  document.body.classList.toggle("dark", dark);
}

function saveState() {
  localStorage.setItem("news_bookmarks", JSON.stringify(state.bookmarks));
  localStorage.setItem("news_pref_categories", JSON.stringify(state.preferredCategories));
  localStorage.setItem("news_theme", state.theme);
}

async function ensureData() {
  if (!state.categories.length) state.categories = await fetchCategories();
  if (!state.posts.length) state.posts = await fetchPosts(1, 20);
}

function card(post, withBookmark = true) {
  const bookmarked = state.bookmarks.some((b) => b.id === post.id);
  return `<article class="card">
    <h3>${post.title}</h3>
    <p>${post.body?.slice(0, 90) || ""}...</p>
    <p class="muted">Category: User ${post.userId} | Author #${post.userId}</p>
    <button data-open="${post.id}">Open</button>
    ${withBookmark ? `<button data-bookmark="${post.id}">${bookmarked ? "Remove Bookmark" : "Bookmark"}</button>` : ""}
  </article>`;
}

function renderHome() {
  const recommended = state.preferredCategories.length
    ? state.posts.filter((p) => state.preferredCategories.includes(String(p.userId)))
    : state.posts.slice(0, 5);

  content.innerHTML = `
    <h2>Breaking News</h2>
    <section class="hscroll">${state.posts.slice(0, 8).map((p) => card(p)).join("")}</section>
    <h2>Recommendation</h2>
    <section class="list">${recommended.slice(0, 8).map((p) => card(p)).join("")}</section>
  `;
}

function renderDiscover() {
  content.innerHTML = `
    <input id="searchInput" placeholder="Search title..." />
    <select id="catFilter">
      <option value="">All Categories</option>
      ${state.categories.map((c) => `<option value="${c.id}">User ${c.id}</option>`).join("")}
    </select>
    <section class="list" id="discoverList"></section>
    <p class="muted" id="discoverStatus">Scroll for more...</p>
  `;
  const list = document.getElementById("discoverList");
  const status = document.getElementById("discoverStatus");
  let q = "";
  let category = "";
  let timeout;
  let renderedIds = new Set();

  const paint = () => {
    const filtered = state.posts.filter((p) => p.title.toLowerCase().includes(q) && (!category || String(p.userId) === category));
    const unique = filtered.filter((p) => !renderedIds.has(p.id));
    list.innerHTML = unique.map((p) => card(p)).join("") || "<p class='muted'>No result.</p>";
  };

  document.getElementById("searchInput").addEventListener("input", (e) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
      q = e.target.value.toLowerCase();
      renderedIds = new Set();
      paint();
    }, 700);
  });
  document.getElementById("catFilter").addEventListener("change", (e) => {
    category = e.target.value;
    renderedIds = new Set();
    paint();
  });

  content.addEventListener("scroll", async () => {
    if (state.loading) return;
    if (content.scrollTop + content.clientHeight < content.scrollHeight - 40) return;
    state.loading = true;
    status.textContent = "Loading...";
    state.page += 1;
    const next = await fetchPosts(state.page, 10);
    next.forEach((p) => {
      if (!state.posts.some((x) => x.id === p.id)) state.posts.push(p);
    });
    renderedIds = new Set();
    paint();
    state.loading = false;
    status.textContent = "Scroll for more...";
  }, { passive: true });

  paint();
}

async function renderDetail(id) {
  const post = await fetchPostBySlug(id);
  const related = state.posts.filter((p) => p.userId === post.userId && p.id !== post.id).slice(0, 3);
  content.innerHTML = `
    <button id="backBtn">Back</button>
    ${card(post)}
    <h3>Related</h3>
    <section class="list">${related.map((p) => card(p, false)).join("")}</section>
  `;
  document.getElementById("backBtn").onclick = () => render();
}

function renderBookmark() {
  content.innerHTML = `<h2>Bookmarks</h2><section class="list">${state.bookmarks.map((p) => card(p)).join("") || "<p class='muted'>No bookmarks.</p>"}</section>`;
}

function renderSettings() {
  content.innerHTML = `
    <h2>Settings</h2>
    <label>Theme
      <select id="theme">
        <option value="light" ${state.theme === "light" ? "selected" : ""}>Light</option>
        <option value="dark" ${state.theme === "dark" ? "selected" : ""}>Dark</option>
        <option value="system" ${state.theme === "system" ? "selected" : ""}>System</option>
      </select>
    </label>
    <label>Preferred Categories</label>
    <div class="list">
      ${state.categories.map((c) => `
        <label><input type="checkbox" data-pref="${c.id}" ${state.preferredCategories.includes(String(c.id)) ? "checked" : ""} /> User ${c.id}</label>
      `).join("")}
    </div>
  `;
  document.getElementById("theme").onchange = (e) => {
    state.theme = e.target.value;
    applyTheme();
    saveState();
  };
  content.querySelectorAll("[data-pref]").forEach((el) => {
    el.addEventListener("change", () => {
      const id = el.dataset.pref;
      state.preferredCategories = el.checked
        ? [...new Set([...state.preferredCategories, id])]
        : state.preferredCategories.filter((x) => x !== id);
      saveState();
    });
  });
}

function wireActions() {
  content.querySelectorAll("[data-open]").forEach((btn) => btn.addEventListener("click", () => renderDetail(btn.dataset.open)));
  content.querySelectorAll("[data-bookmark]").forEach((btn) => btn.addEventListener("click", () => {
    const id = Number(btn.dataset.bookmark);
    const post = state.posts.find((p) => p.id === id) || state.bookmarks.find((p) => p.id === id);
    if (!post) return;
    state.bookmarks = state.bookmarks.some((b) => b.id === id)
      ? state.bookmarks.filter((b) => b.id !== id)
      : [...state.bookmarks, post];
    saveState();
    render();
  }));
}

async function render() {
  await ensureData();
  navButtons.forEach((b) => b.disabled = b.dataset.tab === state.tab);
  if (state.tab === "home") renderHome();
  if (state.tab === "discover") renderDiscover();
  if (state.tab === "bookmark") renderBookmark();
  if (state.tab === "settings") renderSettings();
  wireActions();
}

navButtons.forEach((btn) => btn.addEventListener("click", () => {
  state.tab = btn.dataset.tab;
  render();
}));

if ("serviceWorker" in navigator) {
  navigator.serviceWorker.register("./sw.js");
}

applyTheme();
render();
