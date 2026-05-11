const CACHE_NAME = "mobile-news-v2";
const OFFLINE_FALLBACK = "/game.html";
const APP_SHELL = ["/", "/game.html"];

self.addEventListener("install", (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)));
});

self.addEventListener("fetch", (event) => {
  if (event.request.mode === "navigate") {
    event.respondWith(fetch(event.request).catch(async () => {
      const cache = await caches.open(CACHE_NAME);
      return cache.match(OFFLINE_FALLBACK);
    }));
  }
});
