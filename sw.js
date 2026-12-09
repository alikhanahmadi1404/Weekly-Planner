/* ============================================================
   سرویس‌ورکر برنامه‌ریز هفتگی
   - فونت‌ها و آیکن‌ها: کش اولویت (سریع)
   - CSS/JS: شبکه‌اول با پشتیبان کش (به‌روزرسانی فوری + آفلاین)
   - صفحات: شبکه‌اول با پشتیبان کش
   - api.php: هرگز کش نمی‌شود (داده همیشه زنده)
   ============================================================ */
'use strict';

var VERSION = 'wp-v32';
var STATIC_CACHE = VERSION + '-static';
var RUNTIME_CACHE = VERSION + '-runtime';

/* فایل‌های حیاتی برای اجرای آفلاین — یکی‌یکی کش می‌شوند تا نقص یکی، نصب را خراب نکند */
var CORE = [
  'landing.php',
  'assets/css/style.css',
  'assets/css/charts.css',
  'assets/css/landing.css',
  'assets/vendor/bootstrap/bootstrap.rtl.min.css',
  'assets/vendor/chartjs/chart.umd.min.js',
  'assets/js/i18n.js',
  'assets/js/app.js',
  'assets/js/charts.js',
  'sw.js',
  'assets/fonts/Lalezar-Regular.ttf',
  'assets/fonts/Vazirmatn-Variable.ttf',
  'assets/manifest.json',
  'assets/icons/icon-192.png',
  'assets/icons/icon-512.png',
  'assets/icons/icon-maskable-512.png'
];

self.addEventListener('install', function (e) {
  e.waitUntil(
    caches.open(STATIC_CACHE).then(function (cache) {
      return Promise.all(CORE.map(function (url) {
        return cache.add(new Request(url, { cache: 'reload' })).catch(function () { /* اگر فایلی نبود، نصب شکست نمی‌خورد */ });
      }));
    }).then(function () { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function (e) {
  e.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.map(function (k) {
        if (k !== STATIC_CACHE && k !== RUNTIME_CACHE) return caches.delete(k);
      }));
    }).then(function () { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return; /* POST ها (api) مستقیم به شبکه */

  var url = new URL(req.url);
  if (url.pathname.indexOf('/api.php') !== -1) {
    e.respondWith(fetch(req)); /* داده همیشه زنده؛ بدون کش */
    return;
  }

  /* فونت‌ها و آیکن‌ها: کش‌اول */
  if (url.pathname.indexOf('/assets/fonts/') !== -1 || url.pathname.indexOf('/assets/icons/') !== -1) {
    e.respondWith(
      caches.match(req).then(function (hit) {
        return hit || fetch(req).then(function (res) {
          var copy = res.clone();
          caches.open(STATIC_CACHE).then(function (c) { c.put(req, copy); });
          return res;
        });
      })
    );
    return;
  }

  /* صفحه‌های PHP ممکن است اطلاعات شخصی و نشست کاربر را داشته باشند؛ آن‌ها را کش نمی‌کنیم. */
  if (req.mode === 'navigate' || /\.php(?:$|\?)/i.test(url.pathname)) {
    e.respondWith(fetch(req).catch(function () {
      return caches.match('landing.php').then(function (hit) { return hit || Response.error(); });
    }));
    return;
  }

  /* فایل‌های ثابت: شبکه‌اول با پشتیبان کش */
  e.respondWith(
    fetch(req).then(function (res) {
      if (res && res.ok && res.type === 'basic') {
        var copy = res.clone();
        caches.open(RUNTIME_CACHE).then(function (c) { c.put(req, copy); });
      }
      return res;
    }).catch(function () {
      return caches.match(req).then(function (hit) { return hit || Response.error(); });
    })
  );
});
