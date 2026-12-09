<?php
/* صفحهٔ ورود اعضا — اگر قبلاً وارد شده باشد، مستقیم به داشبورد می‌رود */
/* خطاها روی صفحه نمایش داده نمی‌شوند (رفع مشکل نمایش خطای خام در XAMPP) — فقط در لاگ سرور */
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Tehran');
ini_set('session.cookie_httponly', '1');
if (PHP_VERSION_ID >= 70300) {
    @ini_set('session.cookie_samesite', 'Lax');
}
session_start();
if (!empty($_SESSION['wp_uid'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
/* زبان ذخیره‌شدهٔ کاربر قبل از رندر اعمال می‌شود تا جهت صفحه (RTL/LTR) بدون پرش تنظیم شود */
(function () { try { var l = localStorage.getItem('wp-lang') === 'en' ? 'en' : 'fa';
  document.documentElement.lang = l; document.documentElement.dir = (l === 'fa') ? 'rtl' : 'ltr'; } catch (e) {} })();
</script>
<title>ورود به برنامه‌ریز هفتگی</title>
<meta name="description" content="ورود اعضا به سامانه برنامه‌ریزی و مدیریت کارهای هفته تیمی">
<meta name="theme-color" content="#0d9373">
<link rel="icon" href='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="%230d9373"/><path d="M18 34l10 10 18-22" stroke="white" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>'>
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<link rel="manifest" href="assets/manifest.json">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="برنامه‌ریز هفتگی">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="is-login">

<!-- ═══════════ صفحه ورود اعضا ═══════════ -->
<div class="login-scene">
  <div class="login-card">

    <!-- پنل معرفی (در موبایل پنهان می‌شود) -->
    <aside class="login-side">
      <div class="logo" aria-hidden="true">
        <svg viewBox="0 0 48 48" width="56" height="56">
          <defs>
            <linearGradient id="lg-login" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="rgba(255,255,255,.95)"/><stop offset="1" stop-color="rgba(255,255,255,.75)"/>
            </linearGradient>
          </defs>
          <rect x="2" y="2" width="44" height="44" rx="13" fill="url(#lg-login)"/>
          <path d="M15 24.5l7 7 12-14" stroke="#0d9373" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>
      <h1 data-i18n="برنامه‌ریز هفتگی">برنامه‌ریز هفتگی</h1>
      <p class="tagline" data-i18n="هفته‌ات را برنامه‌ریزی کن، تیم‌ات را هم‌راستا نگه دار؛ همه‌چیز روی یک برد ساده و شیشه‌ای.">هفته‌ات را برنامه‌ریزی کن، تیم‌ات را هم‌راستا نگه دار؛ همه‌چیز روی یک برد ساده و شیشه‌ای.</p>
      <ul class="login-feats">
        <li>
          <span class="f-ico"><span class="icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span></span>
          <span data-i18n="برد هفتگی با کشیدن و رهاکردن کارها بین روزها">برد هفتگی با کشیدن و رهاکردن کارها بین روزها</span>
        </li>
        <li>
          <span class="f-ico"><span class="icon"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/></svg></span></span>
          <span data-i18n="آمار پیشرفت هفته و فیلتر بر اساس هر عضو تیم">آمار پیشرفت هفته و فیلتر بر اساس هر عضو تیم</span>
        </li>
        <li>
          <span class="f-ico"><span class="icon"><svg viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><path d="M7 7h.01"/></svg></span></span>
          <span data-i18n="دسته‌بندی‌های رنگی، اولویت و تکرار هفتگی کارها">دسته‌بندی‌های رنگی، اولویت و تکرار هفتگی کارها</span>
        </li>
      </ul>
      <a class="login-about" href="landing.php">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
        <span data-i18n="معرفی کامل برنامه را ببینید">معرفی کامل برنامه را ببینید</span>
      </a>
    </aside>

    <!-- پنل فرم ورود -->
    <div class="login-main">
      <button class="icon-btn login-theme" id="themeToggle" title="تغییر روشنایی" aria-label="تغییر تم روشن و تاریک" data-i18n-title="تغییر روشنایی" data-i18n-aria="تغییر تم روشن و تاریک"></button>

      <div class="login-brand-sm">
        <div class="logo" aria-hidden="true">
          <svg viewBox="0 0 48 48" width="52" height="52">
            <defs>
              <linearGradient id="lg-login-sm" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#14b891"/><stop offset="1" stop-color="#0b8f6e"/>
              </linearGradient>
            </defs>
            <rect x="2" y="2" width="44" height="44" rx="13" fill="url(#lg-login-sm)"/>
            <path d="M15 24.5l7 7 12-14" stroke="#fff" stroke-width="4.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="brand-text">
          <h1 data-i18n="برنامه‌ریز هفتگی">برنامه‌ریز هفتگی</h1>
          <p data-i18n="سامانه مدیریت کارهای هفته">سامانه مدیریت کارهای هفته</p>
        </div>
      </div>

      <p class="login-lead" data-i18n="برای دیدن وظایف تعیین‌شده، نام کاربری و رمز ورود خود را وارد کنید:">برای دیدن وظایف تعیین‌شده، نام کاربری و رمز ورود خود را وارد کنید:</p>

      <form id="loginForm" autocomplete="off" novalidate>
        <label class="field">
          <span class="field-label" data-i18n="نام کاربری">نام کاربری</span>
          <input type="text" id="usernameInput" maxlength="60" placeholder="نام کاربری خود را وارد کنید" data-i18n-ph="نام کاربری خود را وارد کنید" dir="ltr" autocomplete="username" enterkeyhint="next">
        </label>
        <label class="field">
          <span class="field-label" data-i18n="رمز ورود">رمز ورود</span>
          <span class="pw-wrap">
            <input type="password" id="passwordInput" maxlength="60" placeholder="رمز ورود خود را وارد کنید" data-i18n-ph="رمز ورود خود را وارد کنید" dir="ltr" autocomplete="current-password" enterkeyhint="go">
            <button type="button" class="pw-toggle" id="pwToggle" title="نمایش رمز" aria-label="نمایش رمز" data-i18n-title="نمایش رمز" data-i18n-aria="نمایش رمز"></button>
          </span>
        </label>
        <button type="submit" class="btn primary btn-block" id="loginBtn" data-i18n="ورود به برنامه">ورود به برنامه</button>
        <p class="login-err" id="loginErr" hidden></p>
      </form>

      <a class="login-about login-about-m" href="landing.php">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
        <span data-i18n="معرفی برنامه">معرفی برنامه</span>
      </a>
    </div>

  </div>
</div>

<script src="assets/js/i18n.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
