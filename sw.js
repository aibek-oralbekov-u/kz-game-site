// KZ-199: the city opens from the cache (docs/KZ-ARCHITECTURE/TARGET.md §4.8). The emergency replacement of this file is sw-off.js.
// This worker downloads nothing by itself: it keeps what the page has asked for. The page (src/ui/register-game-worker.ts)
// saves its own document when all its files are in place, and removes the files of the builds nobody uses.
const FILES = 'kz-game-files'; // One cache for all builds: the name of a file carries the hash of its content.
const CITY = '/city3d/city3d.html';
const WAIT = 3000;
// Everything that is neither a page of this list nor a file with a hash goes past the worker:
// /api, /admin, build.json, release.json, VERSION, sw.js, the lists of files, the voice model, the landing page.
const PAGES = { '/': '/', '/index.html': '/', '/voice-engine/': '/voice-engine/', '/voice-engine.html': '/voice-engine/', [CITY]: CITY };
const HASHED = /^\/(?:city3d\/)?assets\/[^/]+-(?:[\w-]{8}|[0-9a-f]{12})\.\w+$/;
const VIDEO = /\.(?:mp4|webm)$/i;

const sameOrigin = value => new URL(value).origin === self.location.origin;
// <audio> and <img> always say "include" together with "no-cors"; only an explicit request with credentials is personal.
const personal = request => request.headers.has('Authorization') || (request.credentials === 'include' && request.mode !== 'no-cors');
const whole = response => response.status === 200 && !response.redirected && (response.type === 'basic' || response.type === 'default');
// A stub of the hosting instead of a file must not stay in the cache for ever.
const isPage = response => /^text\/html/i.test(response.headers.get('Content-Type') || '');

// Without the cache (no space, private mode, broken storage) the game works from the network.
async function find(key) {
  try { return await (await caches.open(FILES)).match(key); } catch { return undefined; }
}
async function store(key, response) {
  try { await (await caches.open(FILES)).put(key, response); } catch { /* The player already has the answer of the network. */ }
}
// Asked without credentials: only a common answer may be kept for everybody.
const anonymous = (key, options) => new Request(key, { credentials: 'omit', mode: 'same-origin', redirect: 'error', ...options });
/** Keeps a page for a launch without the network. A transition carries credentials, so its answer (shown) is never kept, only compared:
 *  while the saved page is the same, nothing is asked. A new or changed page is asked for once more, anonymously. */
async function keepPage(key, shown) {
  try {
    const cache = await caches.open(FILES), saved = await cache.match(key);
    if (saved && await saved.text() === await shown.text()) return;
    const response = await fetch(anonymous(key, { cache: 'no-store' }));
    if (whole(response) && isPage(response)) await cache.put(key, response);
  } catch { /* No network or no space: the page saved before stays. */ }
}

/** A piece of a whole file: a player of sound asks for pieces, and a cache cannot keep them. */
async function cut(response, range) {
  const body = await response.blob(), { size } = body;
  const type = response.headers.get('Content-Type') || 'application/octet-stream';
  const [, from = '', to = ''] = /^bytes=(\d*)-(\d*)$/.exec(range.trim()) || [];
  const start = from ? Number(from) : size - Math.min(size, Number(to));
  const end = from && to ? Math.min(Number(to), size - 1) : size - 1;
  if ((!from && !to) || start > end) return new Response(null, { status: 416, headers: { 'Content-Range': `bytes */${size}` } });
  return new Response(body.slice(start, end + 1, type), { status: 206, headers: {
    'Content-Type': type, 'Content-Length': String(end - start + 1), 'Content-Range': `bytes ${start}-${end}/${size}`, 'Accept-Ranges': 'bytes',
  } });
}

async function file(event, key) {
  const { request } = event, range = request.headers.get('Range');
  let response = await find(key);
  if (!response) {
    // A film starts before it is loaded whole: its pieces come from the network until the page has saved it.
    if (range && VIDEO.test(key)) return fetch(request);
    response = await fetch(anonymous(key)); // Without Range as well: only a whole file may be kept.
    if (whole(response) && !isPage(response)) event.waitUntil(store(key, response.clone()));
  }
  return range && response.status === 200 ? cut(response, range) : response;
}

/** The network first, as the site decides which build is current; the saved page only when the network fails or is slow. */
async function page(event, key, search) {
  const city = key === '/voice-engine/' ? undefined : await find(CITY);
  // Without the network the entrance could only advise to connect: it leads to the saved city.
  const saved = key === '/' && city ? Response.redirect(new URL(CITY + search, self.location.origin).href)
    : key === CITY && city ? city : await find(key === CITY ? '/' : key);
  let timer;
  try {
    const network = fetch(new Request(event.request, { cache: 'no-store' }));
    // The wait is limited only when there is something to show instead.
    const response = await (saved ? Promise.race([network, new Promise(resolve => { timer = setTimeout(resolve, WAIT); })]) : network);
    if (response && (response.status < 500 || !saved)) {
      // The page of the city saves itself, together with its files.
      if (key !== CITY && whole(response)) event.waitUntil(keepPage(key, response.clone()));
      return response;
    }
  } catch (error) { if (!saved) throw error; }
  finally { clearTimeout(timer); }
  return saved;
}

self.addEventListener('install', event => { event.waitUntil(self.skipWaiting()); });
self.addEventListener('activate', event => { event.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', event => {
  const { request } = event;
  if (request.method !== 'GET' || !sameOrigin(request.url)) return;
  const { pathname, search } = new URL(request.url);
  if (request.mode === 'navigate') {
    if (Object.hasOwn(PAGES, pathname)) event.respondWith(page(event, PAGES[pathname], search));
  } else if (HASHED.test(pathname) && !personal(request)) event.respondWith(file(event, self.location.origin + pathname));
});
// The page removes old files only when no other tab can need them; only a worker sees all the tabs.
self.addEventListener('message', event => {
  if (event.data !== 'kz-alone') return;
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(tabs => {
    event.ports[0].postMessage(tabs.filter(tab => tab.frameType !== 'nested').length === 1);
  }));
});
