/*
 * Onco-Oral PWA service worker.
 * Deliberately does not cache pages, API responses, or clinical images because
 * they may contain private health information. Requests stay online-only.
 */
self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});
