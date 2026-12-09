<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Tehran');
ini_set('session.cookie_httponly', '1');
if (PHP_VERSION_ID >= 70300) { @ini_set('session.cookie_samesite', 'Lax'); }
session_start();
if (empty($_SESSION['wp_uid'])) { header('Location: landing.php'); exit; }
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>(function(){try{var l=localStorage.getItem('wp-lang')==='en'?'en':'fa';var t=localStorage.getItem('wp-theme')||'light';document.documentElement.lang=l;document.documentElement.dir=l==='fa'?'rtl':'ltr';document.documentElement.dataset.theme=t;}catch(e){}})();</script>
<title>نمودارها | برنامه‌ریز هفتگی</title>
<meta name="theme-color" content="#0d9373">
<link rel="icon" href='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="%230d9373"/><path d="M18 34l10 10 18-22" stroke="white" stroke-width="7" fill="none" stroke-linecap="round"/></svg>'>
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<link rel="manifest" href="assets/manifest.json">
<meta name="mobile-web-app-capable" content="yes">
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.rtl.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/charts.css">
</head>
<body class="is-app charts-page">
<div class="app">
  <aside class="sidebar" aria-label="ناوبری اصلی" data-i18n-aria="ناوبری اصلی">
    <div class="sidebar-user" id="userChip">
      <span class="avatar" id="meAvatar">؟</span>
      <span class="sidebar-user-text"><strong id="meName">…</strong><small data-i18n="حساب کاربری">حساب کاربری</small></span>
    </div>
    <a class="sidebar-add btn primary" href="index.php?new=1"><span class="icon icon-plus"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span><span data-i18n="افزودن کار جدید">افزودن کار جدید</span></a>
    <nav class="sidebar-nav">
      <a class="nav-link" href="index.php"><span class="icon icon-chart"><svg viewBox="0 0 24 24"><path d="M3 3v18h18M8 15v3M13 10v8M18 5v13"/></svg></span><span data-i18n="داشبورد">داشبورد</span></a>
      <a class="nav-link" href="index.php#weekCard"><span class="icon icon-calendar"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span><span data-i18n="برنامه هفتگی">برنامه هفتگی</span></a>
      <a class="nav-link" href="index.php#board"><span class="icon icon-clipboard"><svg viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h3"/></svg></span><span data-i18n="کارهای من">کارهای من</span></a>
      <a class="nav-link" href="index.php?categories=1"><span class="icon icon-tag"><svg viewBox="0 0 24 24"><path d="M20 13 13 20 3 10V3h7z"/><circle cx="7.5" cy="7.5" r="1"/></svg></span><span data-i18n="دسته‌بندی‌ها">دسته‌بندی‌ها</span></a>
      <a class="nav-link" href="index.php?members=1" id="membersLink" hidden><span class="icon icon-users"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 4a4 4 0 0 1 0 8M18 15a5 5 0 0 1 4 5v1"/></svg></span><span data-i18n="اعضا و کاربران">اعضا و کاربران</span></a>
      <a class="nav-link active" href="charts.php"><span class="icon icon-pie"><svg viewBox="0 0 24 24"><path d="M11 2a10 10 0 1 0 11 11H11z"/><path d="M14 2.5V9h6.5A10 10 0 0 0 14 2.5z"/></svg></span><span data-i18n="نمودارها">نمودارها</span></a>
    </nav>
    <div class="sidebar-bottom">
      <button class="sidebar-tool" id="themeToggle" type="button"><span class="icon icon-moon"><svg viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/></svg></span><span data-i18n="حالت نمایش">حالت نمایش</span></button>
      <a class="sidebar-tool" href="index.php?password=1"><span class="icon icon-key"><svg viewBox="0 0 24 24"><circle cx="8" cy="15" r="5"/><path d="m11.5 11.5 9-9M17 6l2 2M14 9l2 2"/></svg></span><span data-i18n="تغییر رمز">تغییر رمز</span></a>
      <button class="sidebar-tool logout-tool" id="logoutBtn" type="button"><span class="icon icon-logout"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></span><span data-i18n="خروج از حساب">خروج از حساب</span></button>
    </div>
  </aside>

  <div class="app-main">
    <header class="topbar"><div class="topbar-inner">
      <div class="topbar-start"><a class="topbar-brand" href="index.php"><span class="topbar-logo"><svg viewBox="0 0 48 48" width="30" height="30"><rect x="2" y="2" width="44" height="44" rx="14" fill="currentColor"/><path d="M14 24l7 7 14-15" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="topbar-brand-text"><strong data-i18n="برنامه‌ریز هفتگی">برنامه‌ریز هفتگی</strong><small data-i18n="برنامه‌ریزی بهتر، زندگی منظم‌تر">برنامه‌ریزی بهتر، زندگی منظم‌تر</small></span></a></div>
      <div class="topbar-actions"><div class="lang-switch" id="langToggle" role="group" aria-label="تغییر زبان / Switch language"><button type="button" class="lang-opt" data-l="fa">فا</button><button type="button" class="lang-opt" data-l="en">EN</button></div></div>
    </div></header>

    <main class="container charts-container">
      <section class="charts-hero">
        <div><span class="charts-kicker" data-i18n="نمای کلی آماری کارها">نمای کلی آماری کارها</span><h1 data-i18n="تحلیل عملکرد هفته">تحلیل عملکرد هفته</h1><p data-i18n="پیشرفت، اولویت‌ها و توزیع کارهایت را در یک نگاه بررسی کن.">پیشرفت، اولویت‌ها و توزیع کارهایت را در یک نگاه بررسی کن.</p></div>
        <div class="charts-hero-mark" aria-hidden="true">✦</div>
      </section>

      <section class="card charts-weekbar">
        <button class="week-btn" id="prevWeek" type="button"><span class="icon icon-chevron-right"><svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></span><span data-i18n="هفته قبل">هفته قبل</span></button>
        <div class="charts-week-title"><h2 id="weekRange">—</h2><span id="weekMeta" data-i18n="شنبه تا جمعه">شنبه تا جمعه</span></div>
        <button class="week-btn" id="nextWeek" type="button"><span data-i18n="هفته بعد">هفته بعد</span><span class="icon icon-chevron-left"><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></span></button>
        <button class="btn ghost small charts-today" id="todayBtn" type="button" data-i18n="هفته جاری">هفته جاری</button>
      </section>

      <section class="charts-metrics" aria-label="خلاصه آمار">
        <article class="card metric-card metric-total"><span class="metric-icon">▦</span><span class="metric-label" data-i18n="کل کارها">کل کارها</span><strong id="metricTotal">—</strong><small data-i18n="مجموع وظایف ثبت‌شده در این هفته">مجموع وظایف ثبت‌شده در این هفته</small></article>
        <article class="card metric-card metric-done"><span class="metric-icon">✓</span><span class="metric-label" data-i18n="انجام‌شده">انجام‌شده</span><strong id="metricDone">—</strong><small id="metricDoneHint">—</small></article>
        <article class="card metric-card metric-open"><span class="metric-icon">◷</span><span class="metric-label" data-i18n="باقی‌مانده">باقی‌مانده</span><strong id="metricOpen">—</strong><small data-i18n="کارهای تکمیل‌نشده">کارهای تکمیل‌نشده</small></article>
        <article class="card metric-card metric-rate"><span class="metric-icon">％</span><span class="metric-label" data-i18n="درصد پیشرفت">درصد پیشرفت</span><strong id="metricRate">—</strong><small data-i18n="نسبت کارهای انجام‌شده به کل">نسبت کارهای انجام‌شده به کل</small></article>
      </section>

      <section class="charts-grid">
        <article class="card analytics-card analytics-wide"><header class="analytics-head"><div><h3 data-i18n="روند تکمیل روزانه">روند تکمیل روزانه</h3><p data-i18n="مقایسهٔ تعداد کارهای انجام‌شده و کل کارها در روزهای هفته">مقایسهٔ تعداد کارهای انجام‌شده و کل کارها در روزهای هفته</p></div><span class="analytics-tag" data-i18n="شنبه تا جمعه">شنبه تا جمعه</span></header><div class="analytics-canvas"><canvas id="dailyChart" role="img" aria-label="نمودار روند تکمیل روزانه"></canvas></div></article>
        <article class="card analytics-card"><header class="analytics-head"><div><h3 data-i18n="وضعیت کارها">وضعیت کارها</h3><p data-i18n="انجام‌شده و باقی‌مانده">انجام‌شده و باقی‌مانده</p></div></header><div class="analytics-canvas analytics-donut"><canvas id="statusChart" role="img" aria-label="نمودار وضعیت کارها"></canvas></div><div class="chart-center-note" id="statusNote">—</div></article>
        <article class="card analytics-card"><header class="analytics-head"><div><h3 data-i18n="توزیع کارها بر اساس دسته‌بندی">توزیع کارها بر اساس دسته‌بندی</h3><p data-i18n="میزان فعالیت در هر دسته‌بندی">میزان فعالیت در هر دسته‌بندی</p></div></header><div class="analytics-canvas"><canvas id="categoryChart" role="img" aria-label="نمودار دسته‌بندی کارها"></canvas></div></article>
        <article class="card analytics-card"><header class="analytics-head"><div><h3 data-i18n="کارها بر اساس اولویت">کارها بر اساس اولویت</h3><p data-i18n="تعداد وظایف در هر سطح اولویت">تعداد وظایف در هر سطح اولویت</p></div></header><div class="analytics-canvas"><canvas id="priorityChart" role="img" aria-label="نمودار اولویت کارها"></canvas></div></article>
      </section>
      <div class="charts-loading" id="chartsLoading" role="status" data-i18n="در حال دریافت آمار…">در حال دریافت آمار…</div>
      <footer class="charts-footer"><span data-i18n="داده‌ها مستقیماً از فایل JSON برنامه خوانده می‌شوند.">داده‌ها مستقیماً از فایل JSON برنامه خوانده می‌شوند.</span><span>Weekly Planner · v1.0.0</span></footer>
    </main>
  </div>
</div>
<div id="chartsToast" class="toast" role="status" aria-live="polite"></div>
<script src="assets/vendor/chartjs/chart.umd.min.js"></script>
<script src="assets/js/i18n.js"></script>
<script src="assets/js/charts.js"></script>
</body>
</html>
