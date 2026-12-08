/**
 * Service Worker — Toko Istianah
 * Strategi:
 *  - Non-GET (POST/PUT/DELETE): langsung diteruskan ke browser (tidak dicache).
 *  - Endpoint /api/...        : Network-First dengan fallback cache / JSON error (bukan HTML).
 *  - Aset statis (?v=... aman): Network-First dengan fallback cache ({ ignoreSearch: true }).
 *  - Navigasi halaman (HTML)  : Network-First dengan fallback cache ({ ignoreSearch: true }).
 */

const CACHE_NAME    = 'toko-istianah-v9';
const STATIC_ASSETS = [
    '/',
    '/dashboard',
    '/pos',
    '/transactions',
    '/products',
    '/offline',
    '/manifest.json',
    '/favicon.ico',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/js/idb-manager.js',
    // Bootstrap 5 CSS
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
    // Bootstrap Icons
    'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
    // Bootstrap 5 JS
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
];

const STATIC_EXTENSIONS = /\.(js|css|json|ico|png|jpg|jpeg|gif|svg|webp|woff|woff2|ttf|eot)$/i;

// ─── INSTALL: pre-cache aset inti & rute utama secara aman ────────────────────
self.addEventListener('install', (event) => {
    console.log('[SW] Installing version:', CACHE_NAME);
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                console.log('[SW] Pre-caching core assets & pages');
                return Promise.allSettled(
                    STATIC_ASSETS.map((url) => {
                        const req = url.startsWith('/')
                            ? new Request(url, { cache: 'reload' })
                            : url;
                        return cache.add(req).catch((err) =>
                            console.warn('[SW] Pre-cache skipped:', url, err)
                        );
                    })
                );
            })
            .then(() => self.skipWaiting())
    );
});

// ─── ACTIVATE: hapus cache versi lama & ambil alih kontrol klien ─────────────
self.addEventListener('activate', (event) => {
    console.log('[SW] Activating version:', CACHE_NAME);
    event.waitUntil(
        caches.keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_NAME)
                        .map((key) => {
                            console.log('[SW] Deleting old cache:', key);
                            return caches.delete(key);
                        })
                )
            )
            .then(() => self.clients.claim())
    );
});

// ─── FETCH: routing strategi berdasarkan jenis request ───────────────────────
self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Abaikan semua request non-GET (POST, PUT, PATCH, DELETE, dll.)
    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    // Hanya tangani protokol HTTP/HTTPS
    if (!url.protocol.startsWith('http')) return;

    // 1. Endpoint API (/api/...): Network-First, jangan kembalikan halaman HTML
    if (url.origin === self.location.origin && url.pathname.startsWith('/api/')) {
        event.respondWith(networkFirstApi(request));
        return;
    }

    // 2. Navigasi halaman HTML: Network-First, fallback ke Cache
    if (request.mode === 'navigate') {
        event.respondWith(networkFirstNavigate(request, url));
        return;
    }

    // 3. Aset statis (.js, .css, .json, .ico, .png, .svg, font, CDN): Network-First + ignoreSearch
    if (isStaticAsset(request, url)) {
        event.respondWith(networkFirstStatic(request, url));
        return;
    }

    // 4. Request GET lainnya: Network-First + ignoreSearch
    event.respondWith(networkFirstStatic(request, url));
});

// ─── Helper: deteksi aset statis ─────────────────────────────────────────────
function isStaticAsset(request, url) {
    return (
        STATIC_EXTENSIONS.test(url.pathname) ||
        url.hostname.includes('cdn.jsdelivr.net') ||
        ['script', 'style', 'font', 'image', 'manifest'].includes(request.destination)
    );
}

// ─── Helper: Network-First untuk API (/api/...) ──────────────────────────────
async function networkFirstApi(request) {
    try {
        const response = await fetch(request);
        if (response && response.ok) {
            const copy = response.clone();
            const cache = await caches.open(CACHE_NAME);
            await cache.put(request, copy);
        }
        return response;
    } catch {
        const cached = await caches.match(request, { ignoreSearch: true });
        if (cached) return cached;

        return new Response(
            JSON.stringify({ message: 'Offline: gagal terhubung ke server.' }),
            {
                status: 503,
                headers: { 'Content-Type': 'application/json' },
            }
        );
    }
}

// ─── Helper: Network-First untuk aset statis (dukung ?v=...) ─────────────────
async function networkFirstStatic(request, url) {
    try {
        // Pastikan skrip, ikon, dan manifest lokal selalu ambil versi terbaru dari server saat online
        const fetchTarget = (url.origin === self.location.origin && (url.pathname.startsWith('/js/') || url.pathname.startsWith('/icons/') || url.pathname === '/manifest.json'))
            ? new Request(request, { cache: 'no-cache' })
            : request;

        const response = await fetch(fetchTarget);
        if (response && response.ok) {
            const copyPrimary = response.clone();
            const copyPath    = (url.origin === self.location.origin && url.search)
                ? response.clone()
                : null;

            const cache = await caches.open(CACHE_NAME);
            await cache.put(request, copyPrimary);
            if (copyPath) {
                await cache.put(url.pathname, copyPath);
            }
        }
        return response;
    } catch {
        const cached = await caches.match(request, { ignoreSearch: true });
        if (cached) return cached;

        if (url.origin === self.location.origin) {
            const cachedPath = await caches.match(url.pathname, { ignoreSearch: true });
            if (cachedPath) return cachedPath;
        }

        return new Response('Aset tidak tersedia offline.', { status: 503 });
    }
}

// ─── Helper: Network-First untuk navigasi HTML ───────────────────────────────
async function networkFirstNavigate(request, url) {
    try {
        const response = await fetch(request);
        if (response && response.ok) {
            const copyPrimary = response.clone();
            const copyPath    = url.search ? response.clone() : null;

            const cache = await caches.open(CACHE_NAME);
            await cache.put(request, copyPrimary);
            if (copyPath) {
                await cache.put(url.pathname, copyPath);
            }
        }
        return response;
    } catch {
        console.log('[SW] Offline saat memuat halaman, mengambil dari cache:', url.pathname);

        const cached = await caches.match(request, { ignoreSearch: true });
        if (cached) return cached;

        const cachedPath = await caches.match(url.pathname, { ignoreSearch: true });
        if (cachedPath) return cachedPath;

        const offlinePage = await caches.match('/offline', { ignoreSearch: true });
        if (offlinePage) return offlinePage;

        return new Response(
            `<!DOCTYPE html>
            <html lang="id">
            <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Offline - Toko Istianah</title>
            <style>body{font-family:sans-serif;text-align:center;padding:2rem;background:#f5f5f5}.card{background:#fff;padding:2rem;border-radius:12px;max-width:380px;margin:auto;box-shadow:0 2px 10px rgba(0,0,0,.08)}</style></head>
            <body><div class="card"><h2>📡 Mode Offline</h2><p>Halaman ini belum tersimpan di cache lokal. Silakan kembali ke menu <a href="/pos">Kasir</a> atau <a href="/transactions">Riwayat</a>.</p></div></body></html>`,
            { status: 200, headers: { 'Content-Type': 'text/html' } }
        );
    }
}
