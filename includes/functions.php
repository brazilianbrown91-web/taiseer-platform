<?php
/**
 * الدوال المشتركة: الجلسات، الحماية، الصلاحيات، الرسائل، والإشعارات.
 * كل صفحة في المنصة تبدأ بـ: require_once __DIR__ . '/../includes/functions.php';
 */
require_once __DIR__ . '/../config/database.php';

/* ---------------------------------------------------------------- الجلسة */
if (session_status() === PHP_SESSION_NONE) {
    if (SESSION_DRIVER === 'db') {
        require_once __DIR__ . '/session_handler.php';
        session_set_save_handler(new DbSessionHandler(), true);
    }
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params([
        'httponly' => true,   // جافاسكربت ما يقدر يقرأ كوكي الجلسة (حماية من XSS)
        'samesite' => 'Lax',  // حماية إضافية من CSRF
        'secure'   => $https, // على HTTPS: الكوكي لا يُرسل إلا عبر اتصال مشفّر
    ]);
    session_start();
}

// انتهاء الجلسة بعد 30 دقيقة من عدم النشاط
if (isset($_SESSION['user_id'], $_SESSION['last_activity'])
    && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    flash('error', 'انتهت جلستك، سجّل الدخول مرة أخرى.');
}
$_SESSION['last_activity'] = time();

/* ---------------------------------------------------------------- أدوات عامة */
function db(): PDO
{
    return Database::get();
}

// رابط داخل الموقع: url('auth/login.php') → /taiseer/auth/login.php
function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// الحماية من XSS: أي نص من المستخدم يمر عبر e() قبل طباعته في الصفحة
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/* ---------------------------------------------------------------- رسائل النجاح والخطأ */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------------------------------------------------------------- الحماية من CSRF */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

// كل نموذج POST يجب أن يحمل الرمز الصحيح، وإلا نرفض الطلب
function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('انتهت صلاحية النموذج. ارجع للصفحة السابقة وحدّثها ثم حاول مرة أخرى.');
    }
}

/* ---------------------------------------------------------------- المستخدم والصلاحيات */
function current_user(): ?array
{
    static $user = null;
    if ($user === null && isset($_SESSION['user_id'])) {
        $stmt = db()->prepare('SELECT user_id, full_name, email, phone, nationality, user_type, is_active
                               FROM users WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        // حساب موقوف أثناء الجلسة → نخرجه
        if ($user && !$user['is_active']) {
            session_unset();
            $user = null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'سجّل الدخول أولاً.');
        redirect('auth/login.php');
    }
    return $user;
}

// صفحة خاصة بنوع مستخدم واحد: require_role('org')
function require_role(string $role): array
{
    $user = require_login();
    if ($user['user_type'] !== $role) {
        http_response_code(403);
        $pageTitle = 'لا تملك صلاحية';
        require __DIR__ . '/forbidden.php'; // صفحة توضّح الحساب الحالي وتتيح تبديله
        exit;
    }
    return $user;
}

function home_for(string $userType): string
{
    return match ($userType) {
        'admin' => 'admin/dashboard.php',
        'org'   => 'organization/dashboard.php',
        default => 'hajj/dashboard.php',
    };
}

// بيانات الجهة المرتبطة بحساب المستخدم الحالي
function current_org(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM organizations WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

/* ---------------------------------------------------------------- الإشعارات */
function notify(int $userId, string $message, ?string $link = null): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $message, $link]);
}

function unread_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/* ---------------------------------------------------------------- نصوص العرض */
const CATEGORIES = [
    'health'    => 'خدمات صحية',
    'transport' => 'نقل وتنقل',
    'food'      => 'وجبات وسقيا',
    'guide'     => 'إرشاد وترجمة',
    'other'     => 'خدمات عامة',
];

// اسم أيقونة SVG لكل تصنيف (الأيقونات معرّفة في الدالة icon بالأسفل)
const CATEGORY_ICONS = [
    'health' => 'health', 'transport' => 'bus', 'food' => 'food', 'guide' => 'compass', 'other' => 'users',
];

/**
 * أيقونة SVG داخلية (خطية، تأخذ لون النص الحالي).
 * الاستخدام: <?= icon('bell') ?>  — بدل الإيموجي اللي يختلف شكله من جهاز لجهاز.
 */
function icon(string $name, string $class = ''): string
{
    static $paths = [
        'health'   => '<path d="M19 14c1.5-1.5 3-3.3 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/><path d="M3.5 12h5l1.5-3 3 6 1.5-3h6"/>',
        'bus'      => '<rect x="4" y="3" width="16" height="15" rx="2.5"/><path d="M4 11h16M8 7h8M7 21v-3M17 21v-3"/><path d="M7.5 14.5h.01M16.5 14.5h.01"/>',
        'food'     => '<path d="M3 2v7a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6a2 2 0 0 0 2 2h3Zm0 0v7"/>',
        'compass'  => '<circle cx="12" cy="12" r="10"/><path d="m16.2 7.8-2.1 6.3-6.3 2.1 2.1-6.3z"/>',
        'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'bell'     => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'back'     => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'forward'  => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'check'    => '<circle cx="12" cy="12" r="10"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'flag'     => '<path d="M4 22V4c4-2 8 2 16 0v11c-8 2-12-2-16 0"/>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
        'list'     => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2M9 12h6M9 16h4"/>',
        'ticket'   => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 11v2M13 17v2"/>',
        'user'     => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
        'inbox'    => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
        'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'shield'   => '<path d="M20 13c0 5-3.5 7.5-7.7 9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 5L2 7"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'seat'     => '<path d="M7 18v3M17 18v3M5 11V6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v5"/><path d="M3 11a2 2 0 0 1 4 0v3h10v-3a2 2 0 0 1 4 0v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    ];
    $svg = $paths[$name] ?? $paths['check'];
    return '<svg class="icon ' . $class . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor"'
         . ' stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
}

const BOOKING_STATUS = [
    'pending'   => 'قيد المراجعة',
    'confirmed' => 'مؤكد',
    'rejected'  => 'مرفوض',
    'cancelled' => 'ملغي',
    'completed' => 'مكتمل',
];

const ORG_STATUS = [
    'pending'  => 'قيد المراجعة',
    'approved' => 'معتمدة',
    'rejected' => 'مرفوضة',
];

const ORG_TYPES = [
    'charity'    => 'جمعية خيرية',
    'government' => 'جهة حكومية',
    'health'     => 'جهة صحية',
    'other'      => 'أخرى',
];

function badge(string $status, array $labels): string
{
    return '<span class="badge badge-' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}

function fmt_datetime(?string $value): string
{
    return $value ? date('Y/m/d - g:i A', strtotime($value)) : '—';
}
