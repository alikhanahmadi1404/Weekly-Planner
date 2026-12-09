<?php
/**
 * برنامه‌ریز هفتگی — سامانه مدیریت کارهای هفته
 * API بک‌اند با ذخیره‌سازی فایل JSON (بدون نیاز به دیتابیس)
 * سازگار با PHP 7.1 به بالا
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
/* زمان‌بندی و مرز هفته در سراسر برنامه بر اساس ساعت ایران است. */
date_default_timezone_set('Asia/Tehran');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/* نشست PHP برای ورود چندنفره اعضای تیم — کوکی امن (HttpOnly + SameSite) */
ini_set('session.cookie_httponly', '1');
if (PHP_VERSION_ID >= 70300) {
    @ini_set('session.cookie_samesite', 'Lax');
}
session_start();

define('DATA_DIR',  __DIR__ . '/data');
define('DATA_FILE', DATA_DIR . '/planner.json');

const PRIORITIES = ['high', 'medium', 'low'];

const LOGIN_MAX_TRIES   = 5;   /* حداکثر تلاش ناموفق */
const LOGIN_LOCK_SECONDS = 300; /* مدت قفل ورود (۵ دقیقه) */
const BACKUP_KEEP       = 7;   /* تعداد بکاپ‌های نگهداری‌شده */

/* ---------------------------------- توابع کمکی ---------------------------------- */

function respond(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $code = 400): void
{
    respond(['ok' => false, 'error' => $message], $code);
}

/* اگر خطای مرگبار (fatal) رخ دهد، به‌جای پاسخ خالی یا ناقص، JSON تمیز برگردان
   تا رابط کاربری پیام واضح ببیند و صفحه خراب نشود */
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err !== null && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'error' => 'خطای غیرمنتظرهٔ سرور؛ لطفاً دوباره تلاش کنید'], JSON_UNESCAPED_UNICODE);
    }
});

function cleanStr($value, int $max = 500): string
{
    $text = trim((string)($value ?? ''));
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    /* سازگاری با هاست‌هایی که افزونهٔ mbstring ندارند */
    if (preg_match_all('/./us', $text, $chars) !== false) {
        return implode('', array_slice($chars[0], 0, $max));
    }
    return substr($text, 0, $max);
}

function unicodeLength(string $text): int
{
    if (function_exists('mb_strlen')) return mb_strlen($text, 'UTF-8');
    if (preg_match_all('/./us', $text, $chars) !== false) return count($chars[0]);
    return strlen($text);
}

function validWeek(string $week): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
        return false;
    }
    $ts = strtotime($week);
    return $ts !== false && date('Y-m-d', $ts) === $week;
}

function newId(string $prefix): string
{
    return $prefix . '_' . bin2hex(random_bytes(6));
}

/** شنبه‌ی هفته‌ی جاری (هفته‌ی ایرانی: شنبه تا جمعه) */
function currentWeekStart(): string
{
    $daysSinceSaturday = ((int)date('N') + 1) % 7;
    return date('Y-m-d', strtotime('-' . $daysSinceSaturday . ' days'));
}

/** تبدیل ارقام لاتین به فارسی برای پیام‌ها */
function faNumPhp($v): string
{
    return strtr((string)$v, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

/* ---------------------------------- امنیت رمز و ورود ---------------------------------- */

/** آیا رشتهٔ ذخیره‌شده، هش رمز PHP است (و نه متن ساده)؟ */
function isPasswordHash(string $pw): bool
{
    return strlen($pw) >= 60 && $pw[0] === '$';
}

function hashPassword(string $pw): string
{
    return password_hash($pw, PASSWORD_DEFAULT);
}

/** فایل ثبت تلاش‌های ناموفق ورود (بیرون از planner.json) */
function attemptsFile(): string
{
    return DATA_DIR . '/login_attempts.json';
}

function loadAttempts(): array
{
    $raw = @file_get_contents(attemptsFile());
    $d = json_decode((string)$raw, true);
    return is_array($d) ? $d : [];
}

function saveAttempts(array $a): void
{
    /* پاکسازی رکوردهای منقضی */
    $now = time();
    foreach ($a as $k => $v) {
        $until = isset($v['locked_until']) ? (int)$v['locked_until'] : 0;
        $last  = isset($v['last']) ? (int)$v['last'] : 0;
        if ($until < $now && ($now - $last) > 900) {
            unset($a[$k]);
        }
    }
    @file_put_contents(attemptsFile(), json_encode($a, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/** ثانیه‌های باقی‌ماندهٔ قفل ورود برای نام کاربری (۰ = آزاد) */
function loginLockRemaining(string $username): int
{
    $a = loadAttempts();
    if (!isset($a[$username]['locked_until'])) {
        return 0;
    }
    return max(0, (int)$a[$username]['locked_until'] - time());
}

function loginFail(string $username): void
{
    $a = loadAttempts();
    $e = (isset($a[$username]) && is_array($a[$username])) ? $a[$username] : [];
    $e['count'] = (isset($e['count']) ? (int)$e['count'] : 0) + 1;
    $e['last']  = time();
    if ($e['count'] >= LOGIN_MAX_TRIES) {
        $e['locked_until'] = time() + LOGIN_LOCK_SECONDS;
        $e['count'] = 0;
    }
    $a[$username] = $e;
    saveAttempts($a);
}

function loginSuccess(string $username): void
{
    $a = loadAttempts();
    if (isset($a[$username])) {
        unset($a[$username]);
        saveAttempts($a);
    }
}

/* ---------------------------------- بکاپ خودکار روزانه ---------------------------------- */

/** اولین نوشتنِ هر روز، از وضعیت قبلی داده‌ها یک بکاپ در data/backups می‌گذارد (۷ نسخهٔ آخر) */
function maybeBackup(): void
{
    if (!file_exists(DATA_FILE) || (int)@filesize(DATA_FILE) === 0) {
        return;
    }
    $bdir = DATA_DIR . '/backups';
    if (!is_dir($bdir) && !@mkdir($bdir, 0775, true) && !is_dir($bdir)) {
        return;
    }
    $target = $bdir . '/planner-' . date('Y-m-d') . '.json';
    if (file_exists($target)) {
        return;
    }
    @copy(DATA_FILE, $target);
    $files = glob($bdir . '/planner-*.json');
    if (is_array($files) && count($files) > BACKUP_KEEP) {
        sort($files);
        foreach (array_slice($files, 0, count($files) - BACKUP_KEEP) as $old) {
            @unlink($old);
        }
    }
}

/* ---------------------------------- نشست و احراز هویت اعضا ---------------------------------- */

function currentUid(): string
{
    return isset($_SESSION['wp_uid']) ? (string)$_SESSION['wp_uid'] : '';
}

/** اطلاعات عمومی کاربر (بدون رمز عبور) */
function publicUser(array $u): array
{
    return array(
        'id'       => $u['id'],
        'name'     => isset($u['name']) ? $u['name'] : '',
        'username' => isset($u['username']) ? $u['username'] : '',
        'role'     => isset($u['role']) ? $u['role'] : 'member',
        'color'    => isset($u['color']) ? $u['color'] : '#0d9373',
    );
}

/** اگر کاربر وارد نشده باشد، خطای 401 برمی‌گرداند */
function requireUid(array $users): string
{
    $uid = currentUid();
    foreach ($users as $u) {
        if ($u['id'] === $uid) {
            return $uid;
        }
    }
    fail('برای انجام این کار ابتدا وارد حساب خود شوید.', 401);
}

/** فقط مدیر تیم */
function requireAdmin(array $users): string
{
    $uid = requireUid($users);
    foreach ($users as $u) {
        if ($u['id'] === $uid && (isset($u['role']) ? $u['role'] : '') === 'admin') {
            return $uid;
        }
    }
    fail('این بخش فقط برای مدیر تیم در دسترس است.', 403);
}

/** نقش کاربر: admin یا member */
function roleOf(array $users, string $uid): string
{
    foreach ($users as $u) {
        if ($u['id'] === $uid) {
            return isset($u['role']) ? $u['role'] : 'member';
        }
    }
    return 'member';
}

/** مسئول کار: فقط همان کاربر (برای اعضای عادی) */
function assertOwnTask(array $tasks, string $uid, string $taskId): void
{
    $idx = array_search($taskId, array_column($tasks, 'id'), true);
    if ($idx !== false
        && (isset($tasks[$idx]['assignee_id']) ? $tasks[$idx]['assignee_id'] : '') !== $uid) {
        fail('شما فقط به کارهای خودتان دسترسی دارید.', 403);
    }
}

/* ---------------------------------- داده‌های اولیه ---------------------------------- */

function seedUsers(): array
{
    $now = date('c');
    return array(
        array('id' => 'u_admin', 'name' => 'مدیر', 'username' => 'admin', 'password' => '1111', 'role' => 'admin',  'color' => '#0d9373', 'created_at' => $now),
        array('id' => 'u_sara',  'name' => 'سارا', 'username' => 'sara',  'password' => '2222', 'role' => 'member', 'color' => '#0ea5a4', 'created_at' => $now),
        array('id' => 'u_reza',  'name' => 'رضا',  'username' => 'reza',  'password' => '3333', 'role' => 'member', 'color' => '#f59e0b', 'created_at' => $now),
    );
}

function seedCategories(): array
{
    $now = date('c');
    return array(
        array('id' => 'cat_work',     'name' => 'کاری',  'color' => '#6366f1', 'created_at' => $now),
        array('id' => 'cat_personal', 'name' => 'شخصی', 'color' => '#ec4899', 'created_at' => $now),
        array('id' => 'cat_study',    'name' => 'درسی',  'color' => '#0ea5e9', 'created_at' => $now),
        array('id' => 'cat_health',   'name' => 'سلامت', 'color' => '#10b981', 'created_at' => $now),
        array('id' => 'cat_home',     'name' => 'خانه',  'color' => '#f59e0b', 'created_at' => $now),
    );
}

function seedTasks(): array
{
    $week = currentWeekStart();
    $now  = date('c');
    return array(
        array(
            'id' => 't_welcome', 'title' => 'با امکانات برنامه‌ریز آشنا شوید',
            'goal' => 'آزمودن افزودن، ویرایش و جابه‌جایی کارها',
            'description' => 'این یک کار نمونه است و می‌توانید حذفش کنید. با دکمه افزودن در هر روز، کار جدید بسازید و کارها را با کشیدن و رهاکردن بین روزها جابه‌جا کنید.',
            'category_id' => 'cat_personal', 'week' => $week, 'day' => 0,
            'assignee_id' => 'u_admin',
            'priority' => 'medium', 'done' => false,
            'created_at' => $now, 'updated_at' => $now,
        ),
        array(
            'id' => 't_sport', 'title' => 'نیم ساعت ورزش',
            'goal' => 'حفظ نشاط و انرژی در طول هفته',
            'description' => '',
            'category_id' => 'cat_health', 'week' => $week, 'day' => 2,
            'assignee_id' => 'u_sara',
            'priority' => 'low', 'done' => false,
            'created_at' => $now, 'updated_at' => $now,
        ),
        array(
            'id' => 't_review', 'title' => 'مرور برنامه هفته بعد',
            'goal' => 'شروع هفته جدید با برنامه‌ای مشخص',
            'description' => '',
            'category_id' => 'cat_work', 'week' => $week, 'day' => 3,
            'assignee_id' => 'u_reza',
            'priority' => 'high', 'done' => false,
            'created_at' => $now, 'updated_at' => $now,
        ),
    );
}

/* ---------------------------------- قابلیت‌ها: کار تکراری، کپی هفته، تعطیلی ---------------------------------- */

/** زمان معتبر HH:MM یا رشتهٔ خالی */
function validTime(string $t): bool
{
    return $t === '' || (bool)preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $t);
}

/**
 * تولید خودکار نمونه‌های کارهای هفتگی برای هفتهٔ درخواستی.
 * هر کار با repeat=weekly الگوی هفته‌های قبل است؛ برای هفتهٔ جاری/آینده،
 * یک نسخهٔ عادی (repeat_src = شناسهٔ الگو) ساخته می‌شود — بدون تکرار، با tombstone برای حذف‌شده‌ها.
 */
function materializeWeekly(array &$data, string $week): bool
{
    $changed = false;
    $tomb = (isset($data['repeat_deleted']) && is_array($data['repeat_deleted'])) ? $data['repeat_deleted'] : [];
    $existing = [];
    foreach ($data['tasks'] as $t) {
        if ((string)(isset($t['week']) ? $t['week'] : '') === $week && isset($t['repeat_src'])) {
            $existing[(string)$t['repeat_src']] = true;
        }
    }
    foreach ($data['tasks'] as $tpl) {
        if ((isset($tpl['repeat']) ? $tpl['repeat'] : 'none') !== 'weekly') {
            continue;
        }
        if ((string)(isset($tpl['week']) ? $tpl['week'] : '') >= $week) {
            continue; /* الگو در همین هفته یا آینده است؛ خودش نمایش داده می‌شود */
        }
        if (isset($existing[(string)$tpl['id']]) || in_array($tpl['id'] . '@' . $week, $tomb, true)) {
            continue;
        }
        $inst = $tpl;
        $inst['id']         = newId('t');
        $inst['week']       = $week;
        $inst['done']       = false;
        $inst['repeat']     = 'none';
        $inst['repeat_src'] = (string)$tpl['id'];
        $inst['created_at'] = date('c');
        $inst['updated_at'] = date('c');
        $data['tasks'][] = $inst;
        $changed = true;
    }
    return $changed;
}

/* ---------------------------------- ذخیره‌سازی ---------------------------------- */

function ensureStorage(): void
{
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0775, true) && !is_dir(DATA_DIR)) {
        fail('امکان ایجاد پوشه داده‌ها وجود ندارد.', 500);
    }
    $htaccess = DATA_DIR . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
        @file_put_contents(DATA_DIR . '/index.html', '');
    }
    if (!file_exists(DATA_FILE)) {
        store(array(
            'version'    => 2,
            'users'      => seedUsers(),
            'categories' => seedCategories(),
            'tasks'      => seedTasks(),
        ));
    }
}

function load(): array
{
    ensureStorage();
    $fp = @fopen(DATA_FILE, 'r');
    if (!$fp) {
        fail('خواندن فایل داده ممکن نیست.', 500);
    }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        fail('فایل داده خراب است؛ لطفاً با پشتیبانی سرور تماس بگیرید.', 500);
    }
    $data['categories'] = array_values(is_array(isset($data['categories']) ? $data['categories'] : null) ? $data['categories'] : array());
    $data['tasks']      = array_values(is_array(isset($data['tasks']) ? $data['tasks'] : null) ? $data['tasks'] : array());
    return migrate($data);
}

/** ارتقای ساختار داده‌های قدیمی: افزودن اعضای تیم و فیلد «مسئول انجام» */
function migrate(array $data): array
{
    $changed = false;

    /* ترمیم یک‌بارهٔ داده‌های قدیمی: اگر تنها کارهای موجود در فایل همان کارهای نمونه باشند
       و در هفته‌های گذشته جا مانده باشند، به هفتهٔ جاری منتقل می‌شوند تا برد اولیه خالی دیده نشود.
       بعد از اولین اجرا علامت seed_healed ثبت می‌شود و دیگر داده کاربر جابه‌جا نمی‌شود. */
    if (empty($data['seed_healed'])) {
        $seedIds = array('t_welcome', 't_sport', 't_review');
        $onlySeed = count($data['tasks']) > 0;
        foreach ($data['tasks'] as $t) {
            if (!in_array((string)(isset($t['id']) ? $t['id'] : ''), $seedIds, true)) {
                $onlySeed = false;
                break;
            }
        }
        if ($onlySeed) {
            $cw = currentWeekStart();
            foreach ($data['tasks'] as &$t) {
                if ((string)(isset($t['week']) ? $t['week'] : '') !== $cw) {
                    $t['week'] = $cw;
                    $changed = true;
                }
            }
            unset($t);
        }
        $data['seed_healed'] = true;
        $changed = true;
    }
    if (!isset($data['users']) || !is_array($data['users']) || count($data['users']) === 0) {
        $data['users'] = seedUsers();
        $changed = true;
    }
    $data['users'] = array_values($data['users']);
    foreach ($data['users'] as &$u) {
        /* ارتقای امنیتی: رمزهای متنی قدیمی به‌صورت خودکار هش می‌شوند */
        if (isset($u['password']) && !isPasswordHash((string)$u['password'])) {
            $u['password'] = hashPassword((string)$u['password']);
            $changed = true;
        }
        if (!isset($u['role']) || !isset($u['color']) || !isset($u['password'])) {
            $u['role']     = isset($u['role'])     ? $u['role']     : 'member';
            $u['color']    = isset($u['color'])    ? $u['color']    : '#0d9373';
            $u['password'] = isset($u['password']) ? $u['password'] : hashPassword('1111');
            $changed = true;
        }
    }
    unset($u);
    foreach ($data['tasks'] as &$t) {
        if (!array_key_exists('assignee_id', $t)) {
            $t['assignee_id'] = '';
            $changed = true;
        }
    }
    unset($t);
    /* ترتیب نمایش کارها: کارهای قدیمی بدون فیلد ترتیب، بر اساس ترتیب فعلی فایل شماره‌گذاری می‌شوند */
    $hasOrd = false;
    foreach ($data['tasks'] as $t) {
        if (isset($t['ord']) && is_numeric($t['ord'])) {
            $hasOrd = true;
            break;
        }
    }
    if (!$hasOrd && count($data['tasks']) > 0) {
        $i = 0;
        foreach ($data['tasks'] as &$t) {
            $t['ord'] = (++$i) * 1000;
        }
        unset($t);
        $changed = true;
    }
    if ($changed) {
        store($data);
    }
    return $data;
}

function store(array $data): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        fail('تبدیل اطلاعات به JSON ناموفق بود؛ ورودی‌ها را بررسی کنید.', 500);
    }

    $fp = @fopen(DATA_FILE, 'c+');
    if (!$fp) {
        fail('نوشتن فایل داده ممکن نیست؛ دسترسی پوشه data را بررسی کنید.', 500);
    }

    /* بکاپ و نوشتن هر دو زیر یک قفل انجام می‌شوند تا درخواست‌های هم‌زمان
       نتوانند بکاپ ناقص بگیرند یا هم‌زمان فایل JSON را بازنویسی کنند. */
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        fail('قفل‌کردن فایل داده ممکن نیست؛ دوباره تلاش کنید.', 500);
    }
    maybeBackup();
    if (!ftruncate($fp, 0)) {
        flock($fp, LOCK_UN);
        fclose($fp);
        fail('پاک‌سازی فایل داده ناموفق بود.', 500);
    }
    rewind($fp);
    $written = fwrite($fp, $json);
    if ($written === false || $written !== strlen($json)) {
        flock($fp, LOCK_UN);
        fclose($fp);
        fail('ذخیره کامل اطلاعات ناموفق بود؛ فضای دیسک و دسترسی پوشه data را بررسی کنید.', 500);
    }
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function readBody(): array
{
    $raw  = file_get_contents('php://input');
    $body = json_decode((string)$raw, true);
    if (!is_array($body)) {
        fail('بدنه درخواست نامعتبر است.');
    }
    return $body;
}

/* ---------------------------------- مسیریابی ---------------------------------- */

ensureStorage();
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

/* GET: دریافت کارهای یک هفته به همراه دسته‌بندی‌ها */
if ($method === 'GET') {
    $action = isset($_GET['action']) ? (string)$_GET['action'] : 'list';
    $data   = load();

    if ($action !== 'list') {
        fail('اکشن ناشناخته است.');
    }

    requireUid($data['users']);
    $uid     = currentUid();
    $isAdmin = roleOf($data['users'], $uid) === 'admin';

    $week = cleanStr(isset($_GET['week']) ? $_GET['week'] : '', 10);
    $hasWeek = ($week !== '' && validWeek($week));
    if ($hasWeek && materializeWeekly($data, $week)) {
        store($data); /* نمونه‌های جدید کارهای هفتگی ثبت شد */
    }
    $tasks = $hasWeek
        ? array_values(array_filter($data['tasks'], function ($t) use ($week) {
            return (isset($t['week']) ? $t['week'] : '') === $week;
        }))
        : $data['tasks'];

    /* اعضای عادی فقط کارهای خودشان را می‌بینند؛ مدیر همه کارها را می‌بیند */
    if (!$isAdmin) {
        $tasks = array_values(array_filter($tasks, function ($t) use ($uid) {
            return (isset($t['assignee_id']) ? $t['assignee_id'] : '') === $uid;
        }));
    }

    $me = null;
    foreach ($data['users'] as $u) {
        if ($u['id'] === currentUid()) {
            $me = publicUser($u);
            break;
        }
    }

    /* حریم خصوصی: اعضای عادی فقط خودشان را می‌بینند؛ فهرست کامل اعضا فقط برای مدیر */
    $usersOut = $isAdmin ? array_map('publicUser', $data['users']) : array($me);

    respond(array(
        'ok'         => true,
        'week'       => $week,
        'me'         => $me,
        'users'      => $usersOut,
        'categories' => $data['categories'],
        'tasks'      => $tasks,
        'holidays'   => (isset($data['holidays']) && is_array($data['holidays'])) ? $data['holidays'] : [],
    ));
}

if ($method !== 'POST') {
    fail('متد مجاز نیست.', 405);
}

$body   = readBody();
$action = (string)(isset($body['action']) ? $body['action'] : '');

switch ($action) {

    /* افزودن یا ویرایش کار */
    case 'save_task': {
        $data    = load();
        $uid     = requireUid($data['users']);
        $isAdmin = roleOf($data['users'], $uid) === 'admin';
        $taskIn  = is_array(isset($body['task']) ? $body['task'] : null) ? $body['task'] : array();

        $id    = cleanStr(isset($taskIn['id']) ? $taskIn['id'] : '', 40);
        $title = cleanStr(isset($taskIn['title']) ? $taskIn['title'] : '', 200);
        if ($title === '') {
            fail('عنوان کار الزامی است.');
        }

        $week = cleanStr(isset($taskIn['week']) ? $taskIn['week'] : '', 10);
        if (!validWeek($week)) {
            fail('هفته انتخابی نامعتبر است.');
        }

        $day = (int)(isset($taskIn['day']) ? $taskIn['day'] : 0);
        if ($day < 0 || $day > 6) {
            fail('روز هفته نامعتبر است.');
        }

        $priority = in_array(isset($taskIn['priority']) ? $taskIn['priority'] : '', PRIORITIES, true)
            ? (string)$taskIn['priority'] : 'medium';

        /* ساعت انجام (اختیاری) و تکرار هفتگی */
        $time = cleanStr(isset($taskIn['time']) ? $taskIn['time'] : '', 5);
        if (!validTime($time)) {
            $time = '';
        }
        $repeat = (isset($taskIn['repeat']) && $taskIn['repeat'] === 'weekly') ? 'weekly' : 'none';
        /* اگر این کار نسخهٔ تولیدشدهٔ یک کار تکراری است، در ویرایش، ارتباطش با الگو حفظ می‌شود؛
           ترتیب نمایش (ord) هم در ویرایش حفظ می‌شود */
        $keepRepeatSrc = '';
        $keepOrd = null;
        if ($id !== '') {
            $oldIdx = array_search($id, array_column($data['tasks'], 'id'), true);
            if ($oldIdx !== false) {
                if (isset($data['tasks'][$oldIdx]['repeat_src'])) {
                    $keepRepeatSrc = (string)$data['tasks'][$oldIdx]['repeat_src'];
                }
                if (isset($data['tasks'][$oldIdx]['ord']) && is_numeric($data['tasks'][$oldIdx]['ord'])) {
                    $keepOrd = (float)$data['tasks'][$oldIdx]['ord'];
                }
            }
        }
        /* جابه‌جایی با درگ: اگر موقعیت مشخصی همراه درخواست باشد، همان موقعیت ثبت می‌شود */
        if (isset($taskIn['ord']) && is_numeric($taskIn['ord'])) {
            $keepOrd = (float)$taskIn['ord'];
        }
        if ($keepOrd === null) {
            /* کار جدید در انتهای روز خودش می‌نشیند */
            $maxOrd = 0.0;
            foreach ($data['tasks'] as $t) {
                if ((string)(isset($t['week']) ? $t['week'] : '') === $week
                    && (int)(isset($t['day']) ? $t['day'] : 0) === $day
                    && isset($t['ord']) && is_numeric($t['ord']) && (float)$t['ord'] > $maxOrd) {
                    $maxOrd = (float)$t['ord'];
                }
            }
            $keepOrd = $maxOrd + 1000;
        }

        $catId = cleanStr(isset($taskIn['category_id']) ? $taskIn['category_id'] : '', 40);
        if ($catId !== '' && !in_array($catId, array_column($data['categories'], 'id'), true)) {
            $catId = '';
        }

        /* مسئول انجام وظیفه (یکی از اعضای تیم) */
        $assigneeId = cleanStr(isset($taskIn['assignee_id']) ? $taskIn['assignee_id'] : '', 40);
        if ($assigneeId !== '' && !in_array($assigneeId, array_column($data['users'], 'id'), true)) {
            $assigneeId = '';
        }

        /* اعضای عادی فقط به کارهای خودشان دسترسی دارند و مسئول انجام همیشه خودشان است */
        if (!$isAdmin) {
            if ($id !== '') {
                assertOwnTask($data['tasks'], $uid, $id);
            }
            $assigneeId = $uid;
        }

        $isNew = ($id === '');
        if ($isNew) {
            $id = newId('t');
        }

        $task = array(
            'id'          => $id,
            'title'       => $title,
            'goal'        => cleanStr(isset($taskIn['goal']) ? $taskIn['goal'] : '', 300),
            'description' => cleanStr(isset($taskIn['description']) ? $taskIn['description'] : '', 1000),
            'category_id' => $catId,
            'assignee_id' => $assigneeId,
            'week'        => $week,
            'day'         => $day,
            'time'        => $time,
            'priority'    => $priority,
            'repeat'      => $repeat,
            'ord'         => $keepOrd,
            'done'        => (bool)(isset($taskIn['done']) ? $taskIn['done'] : false),
            'created_at'  => date('c'),
            'updated_at'  => date('c'),
        );
        if ($keepRepeatSrc !== '' && $repeat !== 'weekly') {
            $task['repeat_src'] = $keepRepeatSrc; /* ویرایش نسخهٔ تولیدشده، ارتباطش با الگو حفظ می‌شود */
        }

        if ($isNew) {
            $data['tasks'][] = $task;
        } else {
            $idx = array_search($id, array_column($data['tasks'], 'id'), true);
            if ($idx === false) {
                fail('کار مورد نظر یافت نشد.', 404);
            }
            $task['created_at'] = isset($data['tasks'][$idx]['created_at']) ? $data['tasks'][$idx]['created_at'] : $task['created_at'];
            $data['tasks'][$idx] = $task;
        }

        store($data);
        respond(array('ok' => true, 'task' => $task));
    }

    /* تغییر وضعیت انجام‌شدن کار */
    case 'toggle_task': {
        $data = load();
        $uid  = requireUid($data['users']);
        $id   = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        $idx  = array_search($id, array_column($data['tasks'], 'id'), true);
        if ($idx === false) {
            fail('کار مورد نظر یافت نشد.', 404);
        }
        if (roleOf($data['users'], $uid) !== 'admin') {
            assertOwnTask($data['tasks'], $uid, $id);
        }
        $data['tasks'][$idx]['done']       = empty($data['tasks'][$idx]['done']);
        $data['tasks'][$idx]['updated_at'] = date('c');
        store($data);
        respond(array('ok' => true, 'task' => $data['tasks'][$idx]));
    }

    /* حذف کار */
    case 'delete_task': {
        $data = load();
        $uid  = requireUid($data['users']);
        $id   = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        $idx  = array_search($id, array_column($data['tasks'], 'id'), true);
        if ($idx === false) {
            fail('کار مورد نظر یافت نشد.', 404);
        }
        if (roleOf($data['users'], $uid) !== 'admin') {
            assertOwnTask($data['tasks'], $uid, $id);
        }
        /* اگر نسخهٔ تولیدشدهٔ یک کار هفتگی حذف شود، دیگر دوباره ساخته نمی‌شود */
        if (isset($data['tasks'][$idx]['repeat_src'])) {
            if (!isset($data['repeat_deleted']) || !is_array($data['repeat_deleted'])) {
                $data['repeat_deleted'] = [];
            }
            $key = (string)$data['tasks'][$idx]['repeat_src'] . '@' . (string)$data['tasks'][$idx]['week'];
            if (!in_array($key, $data['repeat_deleted'], true)) {
                $data['repeat_deleted'][] = $key;
                if (count($data['repeat_deleted']) > 500) {
                    $data['repeat_deleted'] = array_slice($data['repeat_deleted'], -500);
                }
            }
        }
        array_splice($data['tasks'], $idx, 1);
        store($data);
        respond(array('ok' => true));
    }

    /* کپی کارهای هفتهٔ قبل به هفتهٔ فعلی (مدیر: همه؛ عضو: فقط کارهای خودش) */
    case 'copy_week': {
        $data    = load();
        $uid     = requireUid($data['users']);
        $isAdmin = roleOf($data['users'], $uid) === 'admin';
        $from = cleanStr(isset($body['from']) ? $body['from'] : '', 10);
        $to   = cleanStr(isset($body['to']) ? $body['to'] : '', 10);
        if (!validWeek($from) || !validWeek($to) || $from === $to || $from >= $to) {
            fail('هفتهٔ مبدأ و مقصد نامعتبر است.');
        }
        /* امضای کارهای موجود در هفتهٔ مقصد برای جلوگیری از کپی تکراری */
        $targetSig = [];
        foreach ($data['tasks'] as $t) {
            if ((string)(isset($t['week']) ? $t['week'] : '') === $to) {
                $targetSig[(string)$t['title'] . '|' . (string)$t['assignee_id'] . '|' . (string)$t['day']] = true;
            }
        }
        $copied = 0;
        foreach ($data['tasks'] as $t) {
            if ((string)(isset($t['week']) ? $t['week'] : '') !== $from) {
                continue;
            }
            if (!$isAdmin && (string)(isset($t['assignee_id']) ? $t['assignee_id'] : '') !== $uid) {
                continue;
            }
            $sig = (string)$t['title'] . '|' . (string)$t['assignee_id'] . '|' . (string)$t['day'];
            if (isset($targetSig[$sig])) {
                continue; /* همین کار در هفتهٔ مقصد هست */
            }
            $nt = $t;
            /* نسخهٔ کپی‌شده از الگوی تکراری، خودش الگو نمی‌شود */
            $nt['repeat'] = 'none';
            unset($nt['repeat_src']);
            $nt['id']         = newId('t');
            $nt['week']       = $to;
            $nt['done']       = false;
            $nt['created_at'] = date('c');
            $nt['updated_at'] = date('c');
            $data['tasks'][]  = $nt;
            $targetSig[$sig]  = true;
            $copied++;
        }
        if ($copied > 0) {
            store($data);
        }
        respond(array('ok' => true, 'copied' => $copied));
    }

    /* تعطیل‌کردن یک روز خاص (فقط مدیر) */
    case 'save_holiday': {
        $data = load();
        requireAdmin($data['users']);
        $date = cleanStr(isset($body['date']) ? $body['date'] : '', 10);
        if (!validWeek($date)) {
            fail('تاریخ نامعتبر است.');
        }
        if (!isset($data['holidays']) || !is_array($data['holidays'])) {
            $data['holidays'] = [];
        }
        if (!empty($body['holiday'])) {
            $data['holidays'][$date] = 1;
        } else {
            unset($data['holidays'][$date]);
        }
        /* پاکسازی تاریخ‌های خیلی قدیم */
        $min = date('Y-m-d', strtotime('-90 days'));
        foreach ($data['holidays'] as $d => $v) {
            if ((string)$d < $min) {
                unset($data['holidays'][$d]);
            }
        }
        store($data);
        respond(array('ok' => true, 'holidays' => $data['holidays']));
    }

    /* افزودن یا ویرایش دسته‌بندی */
    case 'save_category': {
        $data = load();
        requireUid($data['users']);
        $id   = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        $name = cleanStr(isset($body['name']) ? $body['name'] : '', 60);
        if ($name === '') {
            fail('نام دسته الزامی است.');
        }

        $color = cleanStr(isset($body['color']) ? $body['color'] : '', 9);
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#0d9373';
        }

        foreach ($data['categories'] as $c) {
            if ((isset($c['name']) ? $c['name'] : '') === $name && (isset($c['id']) ? $c['id'] : '') !== $id) {
                fail('دسته‌ای با این نام از قبل وجود دارد.');
            }
        }

        if ($id === '') {
            $category = array('id' => newId('cat'), 'name' => $name, 'color' => $color, 'created_at' => date('c'));
            $data['categories'][] = $category;
        } else {
            $idx = array_search($id, array_column($data['categories'], 'id'), true);
            if ($idx === false) {
                fail('دسته مورد نظر یافت نشد.', 404);
            }
            $data['categories'][$idx]['name']  = $name;
            $data['categories'][$idx]['color'] = $color;
            $category = $data['categories'][$idx];
        }

        store($data);
        respond(array('ok' => true, 'category' => $category));
    }

    /* حذف دسته‌بندی (کارهای مرتبط بدون دسته می‌شوند) */
    case 'delete_category': {
        $data = load();
        requireUid($data['users']);
        $id   = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        $idx  = array_search($id, array_column($data['categories'], 'id'), true);
        if ($idx === false) {
            fail('دسته مورد نظر یافت نشد.', 404);
        }
        array_splice($data['categories'], $idx, 1);
        foreach ($data['tasks'] as &$t) {
            if ((isset($t['category_id']) ? $t['category_id'] : '') === $id) {
                $t['category_id'] = '';
            }
        }
        unset($t);
        store($data);
        respond(array('ok' => true));
    }

    /* ورود عضو تیم — با محدودیت تلاش ناموفق و رمز هش‌شده */
    case 'login': {
        $data = load();
        $username = cleanStr(isset($body['username']) ? $body['username'] : '', 60);
        $password = cleanStr(isset($body['password']) ? $body['password'] : '', 60);
        if ($username === '' || $password === '') {
            fail('نام کاربری و رمز ورود الزامی است.');
        }
        $remaining = loginLockRemaining($username);
        if ($remaining > 0) {
            $msg = ($remaining >= 60)
                ? 'به دلیل تلاش‌های ناموفق، ورود موقتاً قفل شده است؛ ' . faNumPhp((int)ceil($remaining / 60)) . ' دقیقه دیگر دوباره امتحان کنید.'
                : 'به دلیل تلاش‌های ناموفق، ورود موقتاً قفل شده است؛ ' . faNumPhp($remaining) . ' ثانیه دیگر دوباره امتحان کنید.';
            fail($msg, 429);
        }
        foreach ($data['users'] as $u) {
            if ($u['username'] === $username
                && password_verify($password, (string)(isset($u['password']) ? $u['password'] : ''))) {
                $_SESSION['wp_uid'] = $u['id'];
                if (session_id() !== '') {
                    session_regenerate_id(true);
                }
                loginSuccess($username);
                respond(array('ok' => true, 'user' => publicUser($u)));
            }
        }
        loginFail($username);
        $left = LOGIN_MAX_TRIES - (isset(loadAttempts()[$username]['count']) ? (int)loadAttempts()[$username]['count'] : 0);
        fail('رمز ورود اشتباه است. ' . faNumPhp(max(0, $left)) . ' تلاش دیگر باقی مانده است.', 401);
    }

    /* جابه‌جایی ترتیب کار داخل روز خودش با کشیدن و رهاکردن
       prev_id = کاری که باید بعد از آن بیاید، next_id = کاری که قبل از آن می‌آید؛
       ترتیب جدید = نقطهٔ میانی فاصلهٔ آن دو، و اگر فاصله‌ها خیلی کم شد آن روز بازشماری می‌شود */
    case 'reorder_task': {
        $data = load();
        $uid  = requireUid($data['users']);
        $id   = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        $idx  = array_search($id, array_column($data['tasks'], 'id'), true);
        if ($idx === false) {
            fail('کار مورد نظر یافت نشد.', 404);
        }
        if (roleOf($data['users'], $uid) !== 'admin') {
            assertOwnTask($data['tasks'], $uid, $id);
        }
        $ids    = array_column($data['tasks'], 'id');
        $prevId = cleanStr(isset($body['prev_id']) ? $body['prev_id'] : '', 40);
        $nextId = cleanStr(isset($body['next_id']) ? $body['next_id'] : '', 40);
        $pIdx   = ($prevId !== '') ? array_search($prevId, $ids, true) : false;
        $nIdx   = ($nextId !== '') ? array_search($nextId, $ids, true) : false;
        $cur    = (isset($data['tasks'][$idx]['ord']) && is_numeric($data['tasks'][$idx]['ord'])) ? (float)$data['tasks'][$idx]['ord'] : 0.0;
        $ord    = null;
        if ($pIdx !== false && $nIdx !== false) {
            $ord = ((float)$data['tasks'][$pIdx]['ord'] + (float)$data['tasks'][$nIdx]['ord']) / 2;
        } else if ($pIdx !== false) {
            $ord = (float)$data['tasks'][$pIdx]['ord'] + 500;
        } else if ($nIdx !== false) {
            $ord = (float)$data['tasks'][$nIdx]['ord'] / 2;
        }
        if ($ord !== null && abs($ord - $cur) < 0.01) {
            respond(array('ok' => true, 'task' => $data['tasks'][$idx])); /* جای کار تغییر نکرده است */
        }
        if ($ord !== null) {
            $data['tasks'][$idx]['ord'] = $ord;
        }
        $data['tasks'][$idx]['updated_at'] = date('c');

        /* بازشماری ترتیب کارهای همان روز وقتی فاصله‌ها خیلی کوچک شده باشد */
        $week = (string)(isset($data['tasks'][$idx]['week']) ? $data['tasks'][$idx]['week'] : '');
        $day  = (int)(isset($data['tasks'][$idx]['day']) ? $data['tasks'][$idx]['day'] : 0);
        $dayTasks = array();
        foreach ($data['tasks'] as $t) {
            if ((string)(isset($t['week']) ? $t['week'] : '') === $week
                && (int)(isset($t['day']) ? $t['day'] : 0) === $day) {
                $dayTasks[] = $t;
            }
        }
        usort($dayTasks, function ($a, $b) {
            $ao = (isset($a['ord']) && is_numeric($a['ord'])) ? (float)$a['ord'] : 0.0;
            $bo = (isset($b['ord']) && is_numeric($b['ord'])) ? (float)$b['ord'] : 0.0;
            return $ao <=> $bo;
        });
        $renumber = false;
        for ($i = 1; $i < count($dayTasks); $i++) {
            if (abs((float)$dayTasks[$i]['ord'] - (float)$dayTasks[$i - 1]['ord']) < 1) {
                $renumber = true;
                break;
            }
        }
        if ($renumber) {
            $order = array();
            foreach ($dayTasks as $t) {
                $order[] = (string)$t['id'];
            }
            foreach ($data['tasks'] as &$t) {
                $pos = array_search((string)$t['id'], $order, true);
                if ($pos !== false) {
                    $t['ord'] = ((int)$pos + 1) * 1000;
                }
            }
            unset($t);
        }
        store($data);
        respond(array('ok' => true, 'task' => $data['tasks'][$idx]));
    }

    /* خروج از حساب */
    case 'logout': {
        $_SESSION = array();
        if (session_id() !== '') {
            session_destroy();
        }
        respond(array('ok' => true));
    }

    /* تغییر رمز توسط خود کاربر واردشده (بدون نیاز به مدیر) */
    case 'change_password': {
        $data = load();
        $uid  = requireUid($data['users']);
        $idx  = array_search($uid, array_column($data['users'], 'id'), true);
        if ($idx === false) {
            fail('کاربر یافت نشد؛ لطفاً دوباره وارد شوید.', 401);
        }
        $current = cleanStr(isset($body['current']) ? $body['current'] : '', 60);
        $new     = cleanStr(isset($body['new']) ? $body['new'] : '', 60);
        if ($current === '' || $new === '') {
            fail('رمز فعلی و رمز جدید هر دو الزامی است.');
        }
        if (unicodeLength($new) < 8) {
            fail('رمز جدید حداقل باید ۸ نویسه باشد.');
        }
        if (!password_verify($current, (string)(isset($data['users'][$idx]['password']) ? $data['users'][$idx]['password'] : ''))) {
            fail('رمز فعلی اشتباه است.', 401);
        }
        if ($current === $new) {
            fail('رمز جدید باید با رمز فعلی متفاوت باشد.');
        }
        $data['users'][$idx]['password'] = hashPassword($new);
        store($data);
        respond(array('ok' => true));
    }

    /* افزودن یا ویرایش عضو تیم (فقط مدیر) */
    case 'save_user': {
        $data = load();
        $meId = requireAdmin($data['users']);
        $id       = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        $name     = cleanStr(isset($body['name']) ? $body['name'] : '', 60);
        $username = cleanStr(isset($body['username']) ? $body['username'] : '', 60);
        $password = cleanStr(isset($body['password']) ? $body['password'] : '', 60);
        $role     = (isset($body['role']) && $body['role'] === 'admin') ? 'admin' : 'member';
        $color    = cleanStr(isset($body['color']) ? $body['color'] : '', 9);
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#0d9373';
        }
        if ($name === '' || $username === '') {
            fail('نام و نام کاربری الزامی است.');
        }
        if ($id === '' && $password === '') {
            fail('برای عضو جدید رمز ورود الزامی است.');
        }
        /* رمز اعضای تیم: حداقل ۹ و حداکثر ۳۲ رقم عددی */
        if ($password !== '' && !preg_match('/^[0-9]{9,32}$/', $password)) {
            fail('رمز ورود باید حداقل ۹ رقم عددی باشد.');
        }
        foreach ($data['users'] as $u) {
            if ($u['username'] === $username && $u['id'] !== $id) {
                fail('این نام کاربری قبلاً ثبت شده است.');
            }
        }
        if ($id === '') {
            $user = array(
                'id' => newId('u'), 'name' => $name, 'username' => $username,
                'password' => hashPassword($password), 'role' => $role, 'color' => $color,
                'created_at' => date('c'),
            );
            $data['users'][] = $user;
        } else {
            $idx = array_search($id, array_column($data['users'], 'id'), true);
            if ($idx === false) {
                fail('عضو مورد نظر یافت نشد.', 404);
            }
            if ($id === $meId) {
                $role = 'admin'; /* نقش مدیرِ واردشده تغییر نمی‌کند */
            }
            $data['users'][$idx]['name']     = $name;
            $data['users'][$idx]['username'] = $username;
            if ($password !== '') {
                $data['users'][$idx]['password'] = hashPassword($password);
            }
            $data['users'][$idx]['role']  = $role;
            $data['users'][$idx]['color'] = $color;
            $user = $data['users'][$idx];
        }
        store($data);
        respond(array('ok' => true, 'user' => publicUser($user)));
    }

    /* حذف عضو تیم (فقط مدیر) */
    case 'delete_user': {
        $data = load();
        $meId = requireAdmin($data['users']);
        $id   = cleanStr(isset($body['id']) ? $body['id'] : '', 40);
        if ($id === $meId) {
            fail('حساب خودتان قابل حذف نیست.');
        }
        $idx = array_search($id, array_column($data['users'], 'id'), true);
        if ($idx === false) {
            fail('عضو مورد نظر یافت نشد.', 404);
        }
        $adminCount = 0;
        foreach ($data['users'] as $u) {
            if ((isset($u['role']) ? $u['role'] : '') === 'admin') {
                $adminCount++;
            }
        }
        if ((isset($data['users'][$idx]['role']) ? $data['users'][$idx]['role'] : '') === 'admin' && $adminCount <= 1) {
            fail('حداقل یک مدیر باید در تیم باقی بماند.');
        }
        array_splice($data['users'], $idx, 1);
        foreach ($data['tasks'] as &$t) {
            if ((isset($t['assignee_id']) ? $t['assignee_id'] : '') === $id) {
                $t['assignee_id'] = '';
            }
        }
        unset($t);
        store($data);
        respond(array('ok' => true));
    }

    default:
        fail('اکشن ناشناخته است.');
}
