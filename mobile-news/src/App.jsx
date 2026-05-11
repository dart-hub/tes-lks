import { useEffect, useMemo, useState } from "react";
import { getCategories, getPost, getPosts } from "./api";

function useDebounced(value, delay = 700) {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const t = setTimeout(() => setDebounced(value), delay);
    return () => clearTimeout(t);
  }, [value, delay]);
  return debounced;
}

export default function App() {
  const [tab, setTab] = useState("home");
  const [posts, setPosts] = useState([]);
  const [categories, setCategories] = useState([]);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState("");
  const [detail, setDetail] = useState(null);
  const [bookmarks, setBookmarks] = useState(() => JSON.parse(localStorage.getItem("news_bookmarks") || "[]"));
  const [pref, setPref] = useState(() => JSON.parse(localStorage.getItem("news_pref_categories") || "[]"));
  const [theme, setTheme] = useState(() => localStorage.getItem("news_theme") || "system");
  const debouncedSearch = useDebounced(search, 700);

  useEffect(() => {
    getCategories().then(setCategories);
    getPosts(1, 20).then(setPosts);
    if ("serviceWorker" in navigator) navigator.serviceWorker.register("/sw.js");
  }, []);

  useEffect(() => localStorage.setItem("news_bookmarks", JSON.stringify(bookmarks)), [bookmarks]);
  useEffect(() => localStorage.setItem("news_pref_categories", JSON.stringify(pref)), [pref]);
  useEffect(() => {
    localStorage.setItem("news_theme", theme);
    const dark = theme === "dark" || (theme === "system" && window.matchMedia("(prefers-color-scheme: dark)").matches);
    document.body.classList.toggle("dark", dark);
  }, [theme]);

  const filtered = useMemo(() => {
    return posts.filter((p) =>
      p.title.toLowerCase().includes(debouncedSearch.toLowerCase()) &&
      (!category || String(p.userId) === String(category)));
  }, [posts, debouncedSearch, category]);

  const recommendations = useMemo(() => {
    if (!pref.length) return posts.slice(0, 8);
    return posts.filter((p) => pref.includes(String(p.userId))).slice(0, 8);
  }, [posts, pref]);

  useEffect(() => {
    if (tab !== "discover") return;
    const handler = async () => {
      if (window.innerHeight + window.scrollY < document.body.offsetHeight - 120) return;
      const nextPage = page + 1;
      const next = await getPosts(nextPage, 10);
      setPage(nextPage);
      setPosts((prev) => {
        const seen = new Set(prev.map((p) => p.id));
        return [...prev, ...next.filter((p) => !seen.has(p.id))];
      });
    };
    window.addEventListener("scroll", handler, { passive: true });
    return () => window.removeEventListener("scroll", handler);
  }, [page, tab]);

  const openDetail = async (id) => {
    const post = await getPost(id);
    setDetail(post);
  };

  const toggleBookmark = (post) => {
    setBookmarks((prev) => prev.some((x) => x.id === post.id) ? prev.filter((x) => x.id !== post.id) : [...prev, post]);
  };

  const renderCard = (p, showBookmark = true) => (
    <article key={p.id} className="card">
      <h3>{p.title}</h3>
      <p>{(p.body || "").slice(0, 90)}...</p>
      <p className="muted">Category/User: {p.userId}</p>
      <button onClick={() => openDetail(p.id)}>Open</button>
      {showBookmark && <button onClick={() => toggleBookmark(p)}>{bookmarks.some((x) => x.id === p.id) ? "Unbookmark" : "Bookmark"}</button>}
    </article>
  );

  return (
    <>
      <header>News App</header>
      <main>
        {detail ? (
          <section className="list">
            <button onClick={() => setDetail(null)}>Back</button>
            {renderCard(detail)}
            <h3>Related</h3>
            {(posts.filter((p) => p.userId === detail.userId && p.id !== detail.id).slice(0, 3)).map((p) => renderCard(p, false))}
          </section>
        ) : tab === "home" ? (
          <>
            <h2>Breaking News</h2>
            <section className="hscroll">{posts.slice(0, 8).map((p) => renderCard(p))}</section>
            <h2>Recommendation</h2>
            <section className="list">{recommendations.map((p) => renderCard(p))}</section>
          </>
        ) : tab === "discover" ? (
          <>
            <input placeholder="Search..." value={search} onChange={(e) => setSearch(e.target.value)} />
            <select value={category} onChange={(e) => setCategory(e.target.value)}>
              <option value="">All Categories</option>
              {categories.map((c) => <option key={c.id} value={c.id}>{`User ${c.id}`}</option>)}
            </select>
            <section className="list">{filtered.map((p) => renderCard(p))}</section>
          </>
        ) : tab === "bookmark" ? (
          <section className="list">{bookmarks.length ? bookmarks.map((p) => renderCard(p)) : <p className="muted">No bookmarks.</p>}</section>
        ) : (
          <section className="list">
            <label>Theme
              <select value={theme} onChange={(e) => setTheme(e.target.value)}>
                <option value="light">Light</option>
                <option value="dark">Dark</option>
                <option value="system">System</option>
              </select>
            </label>
            <p>Preferred categories</p>
            {categories.map((c) => {
              const checked = pref.includes(String(c.id));
              return (
                <label key={c.id}>
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => setPref((prev) => checked ? prev.filter((x) => x !== String(c.id)) : [...prev, String(c.id)])}
                  />
                  {`User ${c.id}`}
                </label>
              );
            })}
          </section>
        )}
      </main>
      <nav>
        <button onClick={() => setTab("home")} disabled={tab === "home"}>Home</button>
        <button onClick={() => setTab("discover")} disabled={tab === "discover"}>Discover</button>
        <button onClick={() => setTab("bookmark")} disabled={tab === "bookmark"}>Bookmark</button>
        <button onClick={() => setTab("settings")} disabled={tab === "settings"}>Settings</button>
      </nav>
    </>
  );
}
