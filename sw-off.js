// KZ-199: the emergency replacement of sw.js (docs/KZ-ARCHITECTURE/TARGET.md §4.6). Release it under the name sw.js:
// every phone then removes the worker and the caches of the game and works from the network again.
// The save (localStorage) and the voice model (IndexedDB) are not touched. No tab is reloaded or claimed.
// There is no fetch handler: from the first minute every request goes to the network.
self.addEventListener('install', event => { event.waitUntil(self.skipWaiting()); });
self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    try {
      const names = (await caches.keys()).filter(name => name.startsWith('kz-game-'));
      await Promise.allSettled(names.map(name => caches.delete(name)));
    } catch { /* A broken storage must not keep the worker alive. */ }
    await self.registration.unregister();
  })());
});
