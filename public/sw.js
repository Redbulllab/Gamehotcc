/*
 * Service worker tối giản của GameWorldHot (gameworldhot.com).
 * - Giúp website "cài đặt được" như ứng dụng (Android/Chrome).
 * - CHỈ xử lý điều hướng trang (mở trang mới): mất mạng => hiện /offline.html.
 * - KHÔNG lưu đệm trang, API, quảng cáo hay file game => nội dung luôn mới, quảng cáo không bị ảnh hưởng.
 * Đổi VERSION khi sửa offline.html để trình duyệt tải lại.
 */
const VERSION = 'wg-sw-2';
const OFFLINE_URL = '/offline.html';
const OFFLINE_ASSETS = [OFFLINE_URL, '/icons/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(VERSION).then((cache) => cache.addAll(OFFLINE_ASSETS)).then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.mode === 'navigate' && req.method === 'GET') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL)),
        );
        return;
    }
    // Ảnh biểu tượng của trang offline
    if (req.method === 'GET' && new URL(req.url).pathname === '/icons/icon-192.png') {
        event.respondWith(caches.match(req).then((hit) => hit || fetch(req)));
    }
    // Mọi request khác: trình duyệt tự xử lý như bình thường
});
