<?php
/* صفحهٔ معرفی برنامه — عمومی و بدون نیاز به ورود */
/* خطاها روی صفحه نمایش داده نمی‌شوند (رفع مشکل نمایش خطای خام در XAMPP) — فقط در لاگ سرور */
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Tehran');
ini_set('session.cookie_httponly', '1');
if (PHP_VERSION_ID >= 70300) {
    @ini_set('session.cookie_samesite', 'Lax');
}
session_start();
$isLoggedIn = !empty($_SESSION['wp_uid']);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>برنامه‌ریز هفتگی | هفته‌ات را یک‌جا ببین</title>
<meta name="description" content="برد هفتگی ساده برای تیم و خانواده: کارها، تعطیلات، گزارش پیشرفت و تم تاریک — بدون نیاز به دیتابیس، فقط PHP و فایل JSON">
<meta name="theme-color" content="#0d9373">
<link rel="icon" href='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="%230d9373"/><path d="M18 34l10 10 18-22" stroke="white" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>'>
<script>
/* تم مشترک با برنامه (localStorage: wp-theme) — قبل از رندر تا فلش سفید نیاید */
(function () {
  try {
    var t = localStorage.getItem('wp-theme') ||
      (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.dataset.theme = t;
  } catch (e) { /* پیش‌فرض روشن */ }
})();
</script>
<link rel="stylesheet" href="assets/css/landing.css">
</head>
<body class="lp">

<!-- ═══════════ نوار بالا ═══════════ -->
<header class="lp-nav">
  <div class="lp-wrap lp-nav-inner">
    <a class="lp-brand" href="./landing.php" aria-label="برنامه‌ریز هفتگی">
      <svg viewBox="0 0 48 48" width="38" height="38" aria-hidden="true">
        <defs><linearGradient id="lp-lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#14b891"/><stop offset="1" stop-color="#0b8f6e"/></linearGradient></defs>
        <rect x="2" y="2" width="44" height="44" rx="13" fill="url(#lp-lg)"/>
        <path d="M15 24.5l7 7 12-14" stroke="#fff" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <span>
        <span class="lp-brand-name">برنامه‌ریز هفتگی</span><br>
        <span class="lp-brand-sub">سامانه مدیریت کارهای هفته</span>
      </span>
    </a>
    <nav class="lp-nav-links" aria-label="بخش‌های صفحه">
      <a href="#features">امکانات</a>
      <a href="#shots">نماها</a>
      <a href="#start">شروع سریع</a>
    </nav>
    <div class="lp-nav-actions">
      <button class="lp-iconbtn" id="lpTheme" title="تغییر روشنایی" aria-label="تغییر تم روشن و تاریک"></button>
      <a class="lp-btn primary" href="<?php echo $isLoggedIn ? 'index.php' : 'login.php'; ?>">
        <?php echo $isLoggedIn ? 'رفتن به داشبورد' : 'ورود به برنامه'; ?>
      </a>
    </div>
  </div>
</header>

<main>

<!-- ═══════════ هیرو ═══════════ -->
<section class="lp-hero lp-wrap">
  <span class="lp-badge">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/></svg>
    ساده، تیمی و بدون نیاز به دیتابیس
  </span>
  <h1>هفته‌ات را یک‌جا ببین،<br><span class="grad">با تیم، بی‌دردسر</span></h1>
  <p class="lp-sub">برنامه‌ریز هفتگی یک برد ساده و مرتب برای کارهای هفت روزِ هفته است؛ کار اضافه کن، به همکار یا عضو خانواده بسپار، روزهای تعطیل را مشخص کن و پیشرفت را با نمودار ببین.</p>
  <div class="lp-cta-row">
    <a class="lp-btn primary big" href="<?php echo $isLoggedIn ? 'index.php' : 'login.php'; ?>">
      <?php echo $isLoggedIn ? 'رفتن به داشبورد' : 'ورود به برنامه'; ?>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
    </a>
    <a class="lp-btn ghost big" href="#features">آشنایی با امکانات</a>
  </div>

  <div class="lp-shotwrap">
    <div class="lp-frame">
      <div class="lp-frame-bar" aria-hidden="true">
        <span class="lp-frame-dots"><i></i><i></i><i></i></span>
        <span class="lp-frame-url">localhost/weekly-planner</span>
      </div>
      <img src="assets/img/shot-board.webp" alt="نمای برد هفتگی برنامه‌ریز با نمودارهای آماری و کارهای هر روز" width="1280" height="996">
    </div>
  </div>

  <div class="lp-strip" aria-label="ویژگی‌های کلیدی">
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> هفت روز هفته در یک برد</span>
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> چند کاربره با نقش مدیر و عضو</span>
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> تقویم جلالی</span>
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg> نصب روی گوشی (PWA)</span>
  </div>
</section>

<!-- ═══════════ امکانات ═══════════ -->
<section class="lp-sec lp-wrap" id="features">
  <div class="lp-sec-head">
    <span class="lp-kicker">امکانات</span>
    <h2>هر چیزی که برای یک هفتهٔ مرتب لازم دارید</h2>
    <p>نه پیچیده، نه شلوغ — همان کارهای کم اما کاربردی که هر روز به آن‌ها نیاز دارید.</p>
  </div>
  <div class="lp-feats">
    <article class="lp-feat">
      <div class="lp-feat-ico" style="background:rgba(13,147,115,.12);color:#0d9373">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/><rect x="7" y="7" width="10" height="10" rx="2"/></svg>
      </div>
      <h3>برد هفتگی با کشیدن و رهاکردن</h3>
      <p>کارها را بین روزها بکشید و جابه‌جا کنید؛ مرتب‌سازی داخل یک روز هم با کشیدن انجام می‌شود و ترتیبش ذخیره می‌ماند.</p>
    </article>
    <article class="lp-feat">
      <div class="lp-feat-ico" style="background:rgba(14,165,233,.12);color:#0ea5e9">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <h3>چند کاربره با نقش مدیر و عضو</h3>
      <p>مدیر همهٔ کارها را می‌بیند و مسئول هر کار را تعیین می‌کند؛ هر عضو فقط کارهای خودش را می‌بیند و انجام می‌دهد.</p>
    </article>
    <article class="lp-feat">
      <div class="lp-feat-ico" style="background:rgba(236,72,153,.12);color:#ec4899">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 12a11.05 11.05 0 0 0-22 0zm-5 7a3 3 0 0 1-6 0v-7"/></svg>
      </div>
      <h3>روزهای تعطیل</h3>
      <p>با یک کلیک روز را تعطیل کنید؛ ستون تعطیل با برچسب و خط‌چین مشخص می‌شود و هر وقت خواستید برمی‌گردانید.</p>
    </article>
    <article class="lp-feat">
      <div class="lp-feat-ico" style="background:rgba(245,158,11,.14);color:#f59e0b">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
      </div>
      <h3>گزارش و نمودار هفته</h3>
      <p>نمودار کارهای هر روز، عملکرد تک‌تک اعضا و درصد پیشرفت — همه در یک پنجرهٔ «گزارش هفته».</p>
    </article>
    <article class="lp-feat">
      <div class="lp-feat-ico" style="background:rgba(99,102,241,.12);color:#6366f1">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </div>
      <h3>جستجو، دسته‌بندی و کپی هفته</h3>
      <p>کارها را سریع پیدا کنید، با رنگ دسته‌بندی گروه‌بندی کنید و برنامهٔ هفتهٔ قبل را با یک دکمه کپی کنید.</p>
    </article>
    <article class="lp-feat">
      <div class="lp-feat-ico" style="background:rgba(16,185,129,.12);color:#10b981">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>
      </div>
      <h3>تم تاریک و نصب روی گوشی</h3>
      <p>به‌صورت PWA روی گوشی نصب می‌شود، آفلاین هم باز می‌شود و تم تاریک جنگلی برای شب دارد.</p>
    </article>
  </div>
</section>

<!-- ═══════════ گالری نماها ═══════════ -->
<section class="lp-sec lp-wrap" id="shots">
  <div class="lp-sec-head">
    <span class="lp-kicker">نماها</span>
    <h2>یک نگاه به داخل برنامه</h2>
    <p>این همان صفحه‌ای است که بعد از ورود می‌بینید — بدون هیچ آرت‌ورک آماده‌ای؛ همه‌چیز عکس واقعی خود برنامه است.</p>
  </div>
  <div class="lp-shots-grid">
    <figure class="lp-shot">
      <div class="lp-shot-frame">
        <img src="assets/img/shot-dark.webp" alt="داشبورد متریال در تم تاریک جنگلی" loading="lazy" width="1280" height="996">
      </div>
      <figcaption class="lp-shot-cap">
        <h3>تم تاریک جنگلی</h3>
        <p>برای شب‌ها و چشم‌های خسته؛ همهٔ رنگ‌ها در تم تاریک هم مرتب و خوانا هستند.</p>
      </figcaption>
    </figure>
    <div class="lp-shot-row">
      <figure class="lp-shot">
        <div class="lp-shot-frame">
          <img src="assets/img/shot-modal.webp" alt="فرم افزودن کار با هالهٔ رنگین‌کمانی" loading="lazy" width="640" height="1060">
        </div>
        <figcaption class="lp-shot-cap">
          <h3>فرم افزودن کار با هالهٔ رنگین‌کمانی</h3>
          <p>روز، ساعت، دسته‌بندی رنگی، مسئول انجام، اولویت و تکرار هفتگی — همه در یک فرم مرتب.</p>
        </figcaption>
      </figure>
      <figure class="lp-shot">
        <div class="lp-phone">
          <div class="lp-phone-notch" aria-hidden="true"></div>
          <img src="assets/img/shot-mobile.webp" alt="نمای موبایل برنامه‌ریز هفتگی" loading="lazy" width="390" height="844">
        </div>
        <figcaption class="lp-shot-cap">
          <h3>دست روی موبایل</h3>
          <p>ستون امروز خودکار باز می‌شود و دکمه‌ها برای لمس بزرگ شده‌اند.</p>
        </figcaption>
      </figure>
    </div>
  </div>
</section>

<!-- ═══════════ مراحل شروع ═══════════ -->
<section class="lp-sec lp-wrap" id="start">
  <div class="lp-sec-head">
    <span class="lp-kicker">شروع سریع</span>
    <h2>سه قدم تا هفتهٔ مرتب</h2>
    <p>نصبش فقط کپی‌کردن پوشه است؛ بعدش این سه قدم:</p>
  </div>
  <div class="lp-steps">
    <article class="lp-step">
      <div class="lp-step-num">۱</div>
      <h3>وارد شو</h3>
      <p>با نام کاربری و رمزی که مدیر برای تو ساخته وارد شو؛ اگر مدیر باشی، اعضای تیم را از بخش «اعضای تیم» می‌سازی.</p>
    </article>
    <article class="lp-step">
      <div class="lp-step-num">۲</div>
      <h3>کار اضافه کن</h3>
      <p>با دکمهٔ «کار جدید» یا علامت + هر روز، کار بساز؛ روز و ساعت و مسئولش را مشخص کن و اولویتش را تعیین کن.</p>
    </article>
    <article class="lp-step">
      <div class="lp-step-num">۳</div>
      <h3>پیشرفت را ببین</h3>
      <p>با تیک‌زدن کارها نوار پیشرفت بالا می‌رود؛ گزارش هفته نشان می‌دهد هر روز و هر عضو چطور عمل کرده است.</p>
    </article>
  </div>
  <p class="lp-steps-note">حساب‌ها را <b>مدیر</b> از بخش «اعضای تیم» می‌سازد — هر عضو نام کاربری و رمز جداگانهٔ خودش را دارد.</p>
</section>

<!-- ═══════════ دعوت پایانی ═══════════ -->
<section class="lp-final lp-wrap">
  <div class="lp-final-card">
    <h2>همین حالا هفته‌ات را مرتب کن</h2>
    <p>بدون ثبت‌نام پیچیده، بدون دیتابیس — فقط یک پوشهٔ PHP روی هاست خودت.</p>
    <a class="lp-btn white big" href="<?php echo $isLoggedIn ? 'index.php' : 'login.php'; ?>">
      <?php echo $isLoggedIn ? 'رفتن به داشبورد' : 'ورود به برنامه'; ?>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
    </a>
  </div>
</section>

</main>

<!-- ═══════════ فوتر ═══════════ -->
<footer class="lp-wrap lp-footer">
  <span>برنامه‌ریز هفتگی — ساخته‌شده با PHP و HTML و CSS و JavaScript؛ داده‌ها در فایل JSON</span>
  <nav aria-label="پیوندها">
    <a href="<?php echo $isLoggedIn ? 'index.php' : 'login.php'; ?>">ورود به برنامه</a>
    <a href="#features">امکانات</a>
    <a href="#start">شروع سریع</a>
  </nav>
</footer>

<script>
/* دکمهٔ تم صفحهٔ معرفی — هماهنگ با تم ذخیره‌شدهٔ خود برنامه */
(function () {
  var btn = document.getElementById('lpTheme');
  var SUN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';
  var MOON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
  function paint() {
    var dark = document.documentElement.dataset.theme === 'dark';
    btn.innerHTML = dark ? SUN : MOON;
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', dark ? '#0a1410' : '#0d9373');
  }
  btn.addEventListener('click', function () {
    var dark = document.documentElement.dataset.theme === 'dark';
    document.documentElement.dataset.theme = dark ? 'light' : 'dark';
    try { localStorage.setItem('wp-theme', dark ? 'light' : 'dark'); } catch (e) { /* بی‌اهمیت */ }
    paint();
  });
  paint();
})();
</script>
</body>
</html>
