<?php
/* داشبورد اصلی — بازدیدکننده‌ای که وارد نشده، اول صفحهٔ معرفی را می‌بیند */
/* خطاها روی صفحه نمایش داده نمی‌شوند (رفع مشکل نمایش خطای خام در XAMPP) — فقط در لاگ سرور */
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Tehran');
ini_set('session.cookie_httponly', '1');
if (PHP_VERSION_ID >= 70300) {
    @ini_set('session.cookie_samesite', 'Lax');
}
session_start();
if (empty($_SESSION['wp_uid'])) {
    header('Location: landing.php');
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
<title>برنامه‌ریز هفتگی | سامانه مدیریت کارهای هفته</title>
<meta name="description" content="سامانه برنامه‌ریزی و مدیریت کارهای هفته تیمی با ورود اعضا، تعیین مسئول و داشبورد آماری">
<meta name="theme-color" content="#0d9373">
<link rel="icon" href='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="%230d9373"/><path d="M18 34l10 10 18-22" stroke="white" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>'>
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<link rel="manifest" href="assets/manifest.json">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="برنامه‌ریز هفتگی">
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.rtl.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="is-app">

<!-- ═══════════ داشبورد اصلی ═══════════ -->
<div class="app">

  <aside class="sidebar" aria-label="ناوبری اصلی" data-i18n-aria="ناوبری اصلی">
    <div class="sidebar-user" id="userChip" title="حساب کاربری شما" data-i18n-title="حساب کاربری شما">
      <span class="avatar" id="meAvatar"></span>
      <span class="sidebar-user-text"><strong id="meName">…</strong><small data-i18n="حساب کاربری">حساب کاربری</small></span>
    </div>

    <button class="sidebar-add btn primary" id="openAddTask">
      <span class="icon icon-plus"></span><span data-i18n="افزودن کار جدید">افزودن کار جدید</span>
    </button>

    <nav class="sidebar-nav">
      <a class="nav-link active" href="#dashboardHome"><span class="icon icon-chart"></span><span data-i18n="داشبورد">داشبورد</span></a>
      <a class="nav-link" href="#weekCard"><span class="icon icon-calendar"></span><span data-i18n="برنامه هفتگی">برنامه هفتگی</span></a>
      <a class="nav-link" href="#board"><span class="icon icon-clipboard"></span><span data-i18n="کارهای من">کارهای من</span></a>
      <button class="nav-link" id="openCategories"><span class="icon icon-tag"></span><span data-i18n="دسته‌بندی‌ها">دسته‌بندی‌ها</span></button>
      <button class="nav-link" id="openMembers" hidden><span class="icon icon-users"></span><span data-i18n="اعضا و کاربران">اعضا و کاربران</span></button>
      <a class="nav-link" href="charts.php"><span class="icon icon-chart"></span><span data-i18n="نمودارها">نمودارها</span></a>
      <button class="nav-link" id="reportBtn"><span class="icon icon-pie"></span><span data-i18n="گزارش سریع">گزارش سریع</span></button>
    </nav>

    <div class="sidebar-bottom">
      <button class="sidebar-tool" id="themeToggle" title="تغییر تم روشن و تاریک" data-i18n-title="تغییر تم روشن و تاریک"><span class="icon icon-moon"></span><span data-i18n="حالت نمایش">حالت نمایش</span></button>
      <button class="sidebar-tool" id="changePwBtn" title="تغییر رمز ورود" data-i18n-title="تغییر رمز ورود"><span class="icon icon-key"></span><span data-i18n="تغییر رمز">تغییر رمز</span></button>
      <button class="sidebar-tool logout-tool" id="logoutBtn" title="خروج از حساب" data-i18n-title="خروج از حساب"><span class="icon icon-logout"></span><span data-i18n="خروج از حساب">خروج از حساب</span></button>
    </div>
  </aside>

  <div class="app-main">
    <header class="topbar">
      <div class="topbar-inner">
        <div class="topbar-start">
          <a class="topbar-brand" href="#dashboardHome" aria-label="برنامه‌ریز هفتگی — رفتن به داشبورد" data-i18n-aria="برنامه‌ریز هفتگی — رفتن به داشبورد">
            <span class="topbar-logo" aria-hidden="true">
              <svg viewBox="0 0 48 48" width="30" height="30"><rect x="2" y="2" width="44" height="44" rx="14" fill="currentColor"/><path d="M14 24l7 7 14-15" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="topbar-brand-text"><strong data-i18n="برنامه‌ریز هفتگی">برنامه‌ریز هفتگی</strong><small data-i18n="برنامه‌ریزی بهتر، زندگی منظم‌تر">برنامه‌ریزی بهتر، زندگی منظم‌تر</small></span>
          </a>
          <div class="lang-switch" id="langToggle" role="group" aria-label="تغییر زبان / Switch language" title="تغییر زبان / Switch language">
            <button type="button" class="lang-opt" data-l="fa">فا</button><button type="button" class="lang-opt" data-l="en">EN</button>
          </div>
        </div>
      </div>
    </header>

    <main class="container">
      <section class="hero-banner" id="dashboardHome" aria-label="خوش‌آمدگویی" data-i18n-aria="خوش‌آمدگویی">
        <div class="hero-copy">
          <span class="hero-kicker" data-i18n="یک قدم کوچک، یک پیشرفت بزرگ">یک قدم کوچک، یک پیشرفت بزرگ</span>
          <h2 data-i18n="برای یک هفتهٔ پربار آماده‌ای؟">برای یک هفتهٔ پربار آماده‌ای؟</h2>
          <p data-i18n="کارهایت را مرتب کن، پیشرفتت را ببین و با آرامش به هدف‌هایت برس.">کارهایت را مرتب کن، پیشرفتت را ببین و با آرامش به هدف‌هایت برس.</p>
        </div>
        <div class="hero-mark" aria-hidden="true"><span>✦</span><i></i><b></b></div>
      </section>

      <!-- ناوبری هفته و پیشرفت -->
      <section class="card week-card" id="weekCard" aria-label="ناوبری هفته" data-i18n-aria="ناوبری هفته">
        <div class="week-nav">
          <button class="week-btn" id="prevWeek" title="هفته قبل" data-i18n-title="هفته قبل">
            <span class="icon icon-chevron-right"></span><span class="btn-text" data-i18n="هفته قبل">هفته قبل</span>
          </button>
          <div class="week-center">
            <div class="week-range-wrap">
              <h2 id="weekRange">در حال بارگذاری…</h2>
              <span class="badge" id="weekBadge" hidden data-i18n="هفته جاری">هفته جاری</span>
            </div>
            <span class="week-sub" id="weekMeta" data-i18n="شنبه تا جمعه">شنبه تا جمعه</span>
          </div>
          <button class="week-btn" id="nextWeek" title="هفته بعد" data-i18n-title="هفته بعد">
            <span class="btn-text" data-i18n="هفته بعد">هفته بعد</span><span class="icon icon-chevron-left"></span>
          </button>
        </div>

        <div class="week-progress-row" aria-label="پیشرفت هفته" data-i18n-aria="پیشرفت هفته">
          <div class="week-progress"><div class="week-progress-bar" id="weekProgressBar"></div></div>
          <span class="week-progress-text" id="weekProgressText">—</span>
        </div>

        <div class="week-toolbar">
          <button class="btn ghost small" id="todayBtn"><span class="icon icon-calendar"></span><span class="btn-text" data-i18n="هفته جاری">هفته جاری</span></button>
          <button class="btn ghost small" id="copyPrevBtn" title="کپی کارهای هفتهٔ قبل در این هفته" data-i18n-title="کپی کارهای هفتهٔ قبل در این هفته"><span class="icon icon-copy"></span><span class="btn-text" data-i18n="کپی از هفته قبل">کپی از هفته قبل</span></button>
          <div class="search-wrap"><span class="icon icon-search" aria-hidden="true"></span><input type="search" id="taskSearch" placeholder="جستجوی کار…" aria-label="جستجوی کار" data-i18n-ph="جستجوی کار…" data-i18n-aria="جستجوی کار"></div>
          <div class="filter-wrap"><span class="icon icon-filter" aria-hidden="true"></span><select id="categoryFilter" aria-label="فیلتر بر اساس دسته‌بندی" data-i18n-aria="فیلتر بر اساس دسته‌بندی"></select></div>
          <span class="today-label" id="todayLabel">—</span>
        </div>
        <div class="team-chips" id="teamChips" aria-label="فیلتر بر اساس عضو تیم" data-i18n-aria="فیلتر بر اساس عضو تیم"></div>
      </section>

      <div class="dashboard-layout">
        <!-- کارت‌های آماری عمودی در ستون سمت راست -->
        <section class="stats-grid" aria-label="آمار هفته" data-i18n-aria="آمار هفته">
          <div class="stat-heading"><span data-i18n="خلاصهٔ عملکرد">خلاصهٔ عملکرد</span><small data-i18n="این هفته">این هفته</small></div>
          <div class="card stat stat-total">
            <div class="stat-topline"><span class="stat-icon total"><span class="icon icon-clipboard"></span></span><span class="stat-label" data-i18n="کل کارهای هفته">کل کارهای هفته</span></div>
            <div class="stat-info"><span class="stat-num" id="statTotal" data-i18n="۰">۰</span><span class="stat-delta" id="deltaTotal" hidden></span></div>
          </div>
          <div class="card stat stat-done">
            <div class="stat-topline"><span class="stat-icon done"><span class="icon icon-check-circle"></span></span><span class="stat-label" data-i18n="کارهای انجام‌شده">کارهای انجام‌شده</span></div>
            <div class="stat-info"><span class="stat-num" id="statDone" data-i18n="۰">۰</span><span class="stat-delta" id="deltaDone" hidden></span></div>
          </div>
          <div class="card stat stat-remain">
            <div class="stat-topline"><span class="stat-icon remain"><span class="icon icon-clock"></span></span><span class="stat-label" data-i18n="کارهای باقی‌مانده">کارهای باقی‌مانده</span></div>
            <div class="stat-info"><span class="stat-num" id="statRemaining" data-i18n="۰">۰</span></div>
          </div>
          <div class="card stat stat-progress">
            <div class="stat-progress-row">
              <svg class="ring" viewBox="0 0 64 64" aria-hidden="true"><defs><linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#12b28d"/><stop offset="1" stop-color="#0d9373"/></linearGradient></defs><circle class="bg" cx="32" cy="32" r="26"/><circle class="fg" cx="32" cy="32" r="26" stroke="url(#ringGrad)"/></svg>
              <div class="stat-info"><span class="stat-num" id="statPct" data-i18n="۰٪">۰٪</span><span class="stat-label" data-i18n="پیشرفت هفته">پیشرفت هفته</span></div>
            </div>
          </div>
        </section>

        <div class="dashboard-content">
          <!-- برد هفتگی: هفت روز هفته -->
          <section class="board" id="board" aria-live="polite" aria-label="کارهای روزهای هفته" data-i18n-aria="کارهای روزهای هفته"></section>
        </div>
      </div>
    </main>

    <footer class="footer container">
      <div class="kbd-hints" aria-hidden="true"><span><kbd>N</kbd> <span data-i18n="کار جدید">کار جدید</span></span><span><kbd>→</kbd><kbd>←</kbd> <span data-i18n="هفته قبل / بعد">هفته قبل / بعد</span></span><span><kbd>/</kbd> <span data-i18n="جستجو">جستجو</span></span></div>
      <span data-i18n="برنامه‌ریز هفتگی — ساخته‌شده با PHP و HTML و CSS و JavaScript؛ داده‌ها در فایل JSON">برنامه‌ریز هفتگی — ساخته‌شده با PHP و HTML و CSS و JavaScript؛ داده‌ها در فایل JSON</span><small class="app-version">نسخهٔ ۱.۰.۴</small>
    </footer>
  </div>
</div>

<!-- مودال کار: افزودن / ویرایش -->
<div class="modal-backdrop" id="taskModal">
  <div class="modal-wrap gemini-glow">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="taskModalTitle">
    <header class="modal-head">
      <h3 id="taskModalTitle" data-i18n="کار جدید">کار جدید</h3>
      <button class="icon-btn" data-close="taskModal" aria-label="بستن" data-i18n-aria="بستن"><span class="icon icon-x"></span></button>
    </header>
    <form id="taskForm" class="modal-body" novalidate>
      <label class="field">
        <span class="field-label"><span data-i18n="عنوان کار">عنوان کار</span> <b>*</b></span>
        <span class="glow-field gemini-glow"><input id="taskTitle" type="text" maxlength="200" placeholder="مثلاً: مطالعه فصل سوم کتاب" data-i18n-ph="مثلاً: مطالعه فصل سوم کتاب" required></span>
      </label>
      <label class="field">
        <span class="field-label" data-i18n="هدف این کار">هدف این کار</span>
        <input id="taskGoal" type="text" maxlength="300" placeholder="مثلاً: آمادگی برای آزمون پایان ماه" data-i18n-ph="مثلاً: آمادگی برای آزمون پایان ماه">
      </label>
      <label class="field">
        <span class="field-label" data-i18n="توضیحات (اختیاری)">توضیحات (اختیاری)</span>
        <textarea id="taskDesc" rows="2" maxlength="1000" placeholder="جزئیات بیشتر درباره این کار…" data-i18n-ph="جزئیات بیشتر درباره این کار…"></textarea>
      </label>
      <div class="field">
        <span class="field-label" data-i18n="روز هفته">روز هفته</span>
        <div class="chip-group" id="dayChips"></div>
      </div>
      <div class="field field-inline">
        <span class="field-label" data-i18n="ساعت انجام (اختیاری)">ساعت انجام (اختیاری)</span>
        <input id="taskTime" type="time" dir="ltr" aria-label="ساعت انجام کار" data-i18n-aria="ساعت انجام کار">
      </div>
      <div class="field">
        <span class="field-label" data-i18n="دسته‌بندی">دسته‌بندی</span>
        <div class="chip-group" id="catChips"></div>
      </div>
      <div class="field" id="assigneeField">
        <span class="field-label" data-i18n="مسئول انجام">مسئول انجام</span>
        <div class="chip-group" id="assigneeChips"></div>
      </div>
      <div class="field">
        <span class="field-label" data-i18n="اولویت">اولویت</span>
        <div class="chip-group" id="priorityChips"></div>
      </div>
      <div class="field">
        <span class="field-label" data-i18n="تکرار">تکرار</span>
        <div class="chip-group" id="repeatChips"></div>
      </div>
      <footer class="modal-foot">
        <button type="button" class="btn ghost" data-close="taskModal" data-i18n="انصراف">انصراف</button>
        <button type="submit" class="btn primary" id="taskSaveBtn" data-i18n="ذخیره کار">ذخیره کار</button>
      </footer>
    </form>
  </div>
  </div>
</div>

<!-- مودال مدیریت دسته‌بندی‌ها -->
<div class="modal-backdrop" id="catModal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="catModalTitle">
    <header class="modal-head">
      <h3 id="catModalTitle" data-i18n="مدیریت دسته‌بندی‌ها">مدیریت دسته‌بندی‌ها</h3>
      <button class="icon-btn" data-close="catModal" aria-label="بستن" data-i18n-aria="بستن"><span class="icon icon-x"></span></button>
    </header>
    <div class="modal-body">
      <p class="cat-hint" data-i18n="دسته‌بندی‌ها برای گروه‌بندی کارها استفاده می‌شوند؛ هر دسته یک رنگ اختصاصی دارد.">دسته‌بندی‌ها برای گروه‌بندی کارها استفاده می‌شوند؛ هر دسته یک رنگ اختصاصی دارد.</p>
      <div id="catList" class="cat-list"></div>
      <form id="catForm" class="cat-form" novalidate>
        <div class="field-label cat-color-label" data-i18n="رنگ دسته">رنگ دسته</div>
        <div class="palette" id="colorPalette"></div>
        <h4 id="catFormTitle" data-i18n="افزودن دسته جدید">افزودن دسته جدید</h4>
        <input type="hidden" id="catEditingId" value="">
        <div class="cat-form-row">
          <input id="catName" type="text" maxlength="60" placeholder="نام دسته؛ مثلاً: پروژه‌ها" data-i18n-ph="نام دسته؛ مثلاً: پروژه‌ها" required>
          <button type="submit" class="btn primary" id="catSaveBtn" data-i18n="افزودن">افزودن</button>
          <button type="button" class="btn ghost small" id="catCancelBtn" hidden data-i18n="انصراف">انصراف</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- مودال مدیریت اعضای تیم (فقط مدیر) -->
<div class="modal-backdrop" id="memberModal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="memberModalTitle">
    <header class="modal-head">
      <h3 id="memberModalTitle" data-i18n="اعضای تیم">اعضای تیم</h3>
      <button class="icon-btn" data-close="memberModal" aria-label="بستن" data-i18n-aria="بستن"><span class="icon icon-x"></span></button>
    </header>
    <div class="modal-body">
      <p class="cat-hint" data-i18n="اعضای تیم با نام کاربری و رمز ورود وارد می‌شوند و وظایف تعیین‌شده را می‌بینند.">اعضای تیم با نام کاربری و رمز ورود وارد می‌شوند و وظایف تعیین‌شده را می‌بینند.</p>
      <div id="memberList" class="member-list"></div>
      <form id="memberForm" class="cat-form" novalidate>
        <h4 id="memberFormTitle" data-i18n="افزودن عضو جدید">افزودن عضو جدید</h4>
        <input type="hidden" id="memberEditingId" value="">
        <div class="member-form-grid">
          <label class="field">
            <span class="field-label" data-i18n="نام و نام خانوادگی">نام و نام خانوادگی</span>
            <input id="memberName" type="text" maxlength="60" placeholder="مثلاً: سارا محمدی" data-i18n-ph="مثلاً: سارا محمدی">
          </label>
          <label class="field">
            <span class="field-label" data-i18n="نام کاربری">نام کاربری</span>
            <input id="memberUsername" type="text" maxlength="60" placeholder="مثلاً: sara" data-i18n-ph="مثلاً: sara" dir="ltr">
          </label>
          <label class="field">
            <span class="field-label"><span data-i18n="رمز ورود">رمز ورود</span> <span class="muted-inline" id="memberPwHint">(حداقل ۹ رقم)</span></span>
            <input id="memberPassword" type="password" inputmode="numeric" minlength="9" maxlength="32" placeholder="حداقل ۹ رقم" data-i18n-ph="حداقل ۹ رقم" dir="ltr" autocomplete="new-password" required>
          </label>
          <label class="field">
            <span class="field-label" data-i18n="نقش">نقش</span>
            <select id="memberRole">
              <option value="member" data-i18n="عضو">عضو</option>
              <option value="admin" data-i18n="مدیر">مدیر</option>
            </select>
          </label>
        </div>
        <div class="field-label" data-i18n="رنگ پروفایل">رنگ پروفایل</div>
        <div class="palette" id="memberPalette"></div>
        <footer class="modal-foot">
          <button type="button" class="btn ghost" id="memberCancelBtn" hidden data-i18n="انصراف">انصراف</button>
          <button type="submit" class="btn primary" id="memberSaveBtn" data-i18n="افزودن عضو">افزودن عضو</button>
        </footer>
      </form>
    </div>
  </div>
</div>

<!-- مودال گزارش هفته: نمودار روزها + عملکرد اعضا -->
<div class="modal-backdrop" id="reportModal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
    <header class="modal-head">
      <h3 id="reportModalTitle" data-i18n="گزارش هفته">گزارش هفته</h3>
      <button class="icon-btn" data-close="reportModal" aria-label="بستن" data-i18n-aria="بستن"><span class="icon icon-x"></span></button>
    </header>
    <div class="modal-body">
      <p class="cat-hint" id="reportRange">—</p>
      <div class="r-summary" id="reportSummary"></div>
      <div class="field-label"><span data-i18n="کارهای هر روز">کارهای هر روز</span> <span class="muted-inline" data-i18n="(انجام‌شده از کل)">(انجام‌شده از کل)</span></div>
      <div class="chart-canvas-wrap report-canvas"><canvas id="reportDaysChart" role="img" aria-label="نمودار کارهای هر روز" data-i18n-aria="نمودار کارهای هر روز"></canvas></div>
      <div class="r-legend">
        <span><i class="lg-done"></i> <span data-i18n="انجام‌شده">انجام‌شده</span></span>
        <span><i class="lg-rest"></i> <span data-i18n="باقی‌مانده">باقی‌مانده</span></span>
      </div>
      <div class="field-label" style="margin-top:18px"><span data-i18n="عملکرد اعضا">عملکرد اعضا</span></div>
      <div class="r-members" id="reportMembers"></div>
    </div>
  </div>
</div>

<!-- مودال تغییر رمز ورود (هر کاربر برای خودش) -->
<div class="modal-backdrop" id="pwModal">
  <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="pwModalTitle">
    <header class="modal-head">
      <h3 id="pwModalTitle" data-i18n="تغییر رمز ورود">تغییر رمز ورود</h3>
      <button class="icon-btn" data-close="pwModal" aria-label="بستن" data-i18n-aria="بستن"><span class="icon icon-x"></span></button>
    </header>
    <form id="pwForm" class="modal-body" novalidate>
      <p class="cat-hint" data-i18n="برای تأیید هویت، رمز فعلی و رمز جدید (حداقل ۸ نویسه) را وارد کنید. این رمز فقط برای حساب خودتان تغییر می‌کند.">برای تأیید هویت، رمز فعلی و رمز جدید (حداقل ۸ نویسه) را وارد کنید. این رمز فقط برای حساب خودتان تغییر می‌کند.</p>
      <label class="field">
        <span class="field-label"><span data-i18n="رمز فعلی">رمز فعلی</span> <b>*</b></span>
        <input type="password" id="pwCurrent" maxlength="60" placeholder="رمز فعلی شما" data-i18n-ph="رمز فعلی شما" dir="ltr" autocomplete="current-password">
      </label>
      <label class="field">
        <span class="field-label"><span data-i18n="رمز جدید">رمز جدید</span> <b>*</b></span>
        <input type="password" id="pwNew" maxlength="60" placeholder="رمز جدید (حداقل ۸ نویسه)" data-i18n-ph="رمز جدید (حداقل ۸ نویسه)" dir="ltr" autocomplete="new-password">
      </label>
      <label class="field">
        <span class="field-label"><span data-i18n="تکرار رمز جدید">تکرار رمز جدید</span> <b>*</b></span>
        <input type="password" id="pwNew2" maxlength="60" placeholder="همان رمز جدید" data-i18n-ph="همان رمز جدید" dir="ltr" autocomplete="new-password">
      </label>
      <footer class="modal-foot">
        <button type="button" class="btn ghost" data-close="pwModal" data-i18n="انصراف">انصراف</button>
        <button type="submit" class="btn primary" id="pwSaveBtn" data-i18n="ذخیره رمز جدید">ذخیره رمز جدید</button>
      </footer>
    </form>
  </div>
</div>

<!-- مودال تأیید حذف -->
<div class="modal-backdrop modal-static" id="confirmModal">
  <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="confirmMessage">
    <div class="modal-body confirm-body">
      <div class="confirm-icon"><span class="icon icon-trash"></span></div>
      <p id="confirmMessage" data-i18n="آیا مطمئن هستید؟">آیا مطمئن هستید؟</p>
      <footer class="modal-foot center">
        <button class="btn ghost" id="confirmNo" data-i18n="انصراف">انصراف</button>
        <button class="btn danger" id="confirmYes" data-i18n="بله، حذف شود">بله، حذف شود</button>
      </footer>
    </div>
  </div>
</div>

<div id="toast" class="toast" role="status" aria-live="polite"></div>

<script src="assets/vendor/chartjs/chart.umd.min.js"></script>
<script src="assets/js/i18n.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
