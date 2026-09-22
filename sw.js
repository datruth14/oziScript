const cacheName = "cache2"; // Change value to force update

self.addEventListener("install", event => {
	// Kick out the old service worker
	self.skipWaiting();

	event.waitUntil(
		caches.open(cacheName).then(cache => {
			return cache.addAll([
				"/",
				"index.php", // Main HTML file
				"offline.html", // Offline fallback page
				"sw.js",
				"manifest.json",
				"assets/style/default_css/main.css", // Main CSS file
				"assets/style/default_js/main.js", // Main Javascript file
				"assets/media/images/icons/android-chrome-192x192.png", // Favicon, Android Chrome M39+ with 4.0 screen density
				"assets/media/images/icons/android-chrome-512x512.png", // Favicon, Android Chrome M47+ Splash screen with 4.0 screen density
				"assets/media/images/icons/apple-touch-icon.png", // Favicon, Apple default
				"assets/media/images/icons/browserconfig.xml", // IE11 icon configuration file
				"assets/media/images/icons/favicon.ico", // Favicon, IE and fallback for other browsers
				"assets/media/images/icons/favicon-16x16.png", // Favicon, default
				"assets/media/images/icons/favicon-32x32.png", // Favicon, Safari on Mac OS
				"assets/media/images/icons/mstile-150x150.png", // Favicon, Windows 8 / IE11
				"assets/media/images/icons/safari-pinned-tab.svg", // Favicon, Safari pinned tab
				"assets/media/images/icons/site.webmanifest",
			]);
		})
	);
});

self.addEventListener("activate", event => {
	// Delete any non-current cache
	event.waitUntil(
		caches.keys().then(keys => {
			Promise.all(
				keys.map(key => {
					if (![cacheName].includes(key)) {
						return caches.delete(key);
					}
				})
			)
		})
	);
});

// Offline-first, cache-first strategy
// Kick off two asynchronous requests, one to the cache and one to the network
// If there's a cached version available, use it, but fetch an update for next time.
// Gets data on screen as quickly as possible, then updates once the network has returned the latest data.
self.addEventListener("fetch", event => {
	event.respondWith(
		caches.open(cacheName).then(cache => {
			return cache.match(event.request).then(response => {
				return response || fetch(event.request).then(networkResponse => {
					cache.put(event.request, networkResponse.clone());
					return networkResponse;
				});
			})
		})
	);
});