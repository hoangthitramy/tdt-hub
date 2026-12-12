/* TDT Hub – service worker: cho phép cài như ứng dụng và hiện trang ngoại tuyến khi mất mạng.
   Không bao giờ lưu trang HTML có dữ liệu cá nhân; chỉ lưu tệp tĩnh (CSS, JS, ảnh giao diện). */
var VERSION = 'tdt-5.3.5';
var STATIC = 'static-' + VERSION;
var PRECACHE = [
  '/public/offline.html',
  '/public/busy.html',
  '/public/img/logo.png',
  '/public/img/icon-192.png',
  '/public/img/favicon.png'
];

// Hosting miễn phí trả 508/503 khi quá đông, 502/504 khi máy chủ đang bảo trì: chờ một chút rồi thử lại
function isBusy(res) { return res.status === 502 || res.status === 503 || res.status === 504 || res.status === 508; }
function fetchRetry(req, tries) {
  return fetch(req).then(function (res) {
    if (isBusy(res) && tries > 0) {
      return new Promise(function (r) { setTimeout(r, 800 + Math.random() * 1200); }).then(function () { return fetchRetry(req, tries - 1); });
    }
    return res;
  });
}

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(STATIC).then(function (c) { return c.addAll(PRECACHE); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== STATIC; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Đường dẫn bị máy chủ chặn (mã nguồn, tệp ẩn…): để trình duyệt tự xử lý
  if (/^\/(app|storage|tools|docs|media)(\/|$)|\/\./.test(url.pathname)) return;

  // Trang web: luôn lấy mới từ máy chủ; mất mạng thì hiện trang ngoại tuyến
  if (req.mode === 'navigate') {
    e.respondWith(fetchRetry(req, 3).then(function (res) {
      return isBusy(res) ? caches.match('/public/busy.html').then(function (b) { return b || res; }) : res;
    }).catch(function () { return caches.match('/public/offline.html'); }));
    return;
  }

  // Tệp giao diện tĩnh: dùng bản đã lưu, chỉ tải khi chưa có (CSS/JS có ?v= nên đổi phiên bản là đổi địa chỉ)
  if (url.pathname.indexOf('/public/') === 0) {
    e.respondWith(caches.open(STATIC).then(function (c) {
      return c.match(req).then(function (hit) {
        return hit || fetch(req).then(function (res) {
          if (res && res.ok && res.type === 'basic') c.put(req, res.clone());
          return res;
        });
      });
    }));
  }
  // Ảnh/video bài viết, API… đi thẳng qua mạng như bình thường
});
