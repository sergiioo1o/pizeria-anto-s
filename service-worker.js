const CACHE_NAME = "proyecto-pizza-v1";
const CORE_ASSETS = [
  "login.php",
  "roles-theme.css",
  "sistema.js",
  "sistema_reportes.js",
  "manifest.webmanifest",
  "img/app-icon.svg"
];

self.addEventListener("install", (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(CORE_ASSETS)).catch(() => Promise.resolve())
  );
  self.skipWaiting();
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      )
    )
  );
  self.clients.claim();
});

self.addEventListener("fetch", (event) => {
  const requestUrl = new URL(event.request.url);
  if (requestUrl.pathname.includes("/api/")) {
    return;
  }

  const isPhpPage = requestUrl.pathname.endsWith(".php");
  if (isPhpPage) {
    event.respondWith(
      fetch(event.request).catch(() => caches.match("login.php"))
    );
    return;
  }

  event.respondWith(
    fetch(event.request)
      .then((response) => {
        const cloned = response.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, cloned)).catch(() => {});
        return response;
      })
      .catch(() => caches.match(event.request).then((cached) => cached || caches.match("login.php")))
  );
});
