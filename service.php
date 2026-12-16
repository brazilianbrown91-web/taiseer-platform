<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare("
    SELECT s.*, o.org_name, o.org_type, o.description AS org_description, o.contact_phone, o.status AS org_status
    FROM services s
    JOIN organizations o ON o.org_id = s.org_id
    WHERE s.service_id = ?
");
$stmt->execute([$id]);
$service = $stmt->fetch();

if (!$service || !$service['is_active'] || $service['org_status'] !== 'approved') {
    http_response_code(404);
    $pageTitle = 'غير موجودة';
    require __DIR__ . '/includes/header.php';
    echo '<p class="empty">الخدمة غير موجودة أو غير متاحة حالياً. <a href="' . url('services.php') . '">العودة إلى الخدمات</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$user    = current_user();
$left    = (int) $service['max_capacity'] - (int) $service['current_bookings'];
$pct     = $service['max_capacity'] > 0 ? round($service['current_bookings'] / $service['max_capacity'] * 100) : 100;
$expired = strtotime($service['available_to']) < time();

// هل عند الحاج حجز فعال على نفس الخدمة؟
$existing = null;
if ($user && $user['user_type'] === 'hajj') {
    $b = db()->prepare("SELECT booking_id, status FROM bookings
                        WHERE user_id = ? AND service_id = ? AND status IN ('pending','confirmed')");
    $b->execute([$user['user_id'], $id]);
    $existing = $b->fetch() ?: null;
}

$pageTitle = $service['service_name'];
require __DIR__ . '/includes/header.php';
?>
<a class="back" href="<?= url('services.php') ?>"><?= icon('back') ?> كل الخدمات</a>
<div class="detail">
    <article class="card">
        <span class="tag"><?= icon(CATEGORY_ICONS[$service['category']]) ?> <?= e(CATEGORIES[$service['category']]) ?></span>
        <h1><?= e($service['service_name']) ?></h1>
        <p class="lead"><?= nl2br(e($service['description'])) ?></p>
        <dl class="facts">
            <dt>الجهة المقدمة</dt><dd><?= e($service['org_name']) ?> · <?= e(ORG_TYPES[$service['org_type']]) ?></dd>
            <dt>الموقع</dt><dd><?= e($service['location']) ?></dd>
            <dt>يبدأ</dt><dd><?= fmt_datetime($service['available_from']) ?></dd>
            <dt>ينتهي</dt><dd><?= fmt_datetime($service['available_to']) ?></dd>
            <dt>للتواصل</dt><dd dir="ltr"><?= e($service['contact_phone']) ?></dd>
        </dl>
        <h3>عن الجهة</h3>
        <p class="muted"><?= e($service['org_description']) ?></p>
    </article>

    <aside class="card booking-box">
        <h2>الحجز</h2>
        <div class="capacity big"><span style="width: <?= $pct ?>%"></span></div>
        <p><strong><?= max(0, $left) ?></strong> مقعد متبقٍ من <?= (int) $service['max_capacity'] ?></p>

        <?php if ($expired): ?>
            <div class="alert alert-info">انتهى وقت هذه الخدمة.</div>
        <?php elseif (!$user): ?>
            <p class="muted">سجّل الدخول بحساب حاج لتتمكن من الحجز.</p>
            <a class="btn btn-primary btn-block" href="<?= url('auth/login.php') ?>">تسجيل الدخول</a>
        <?php elseif ($user['user_type'] !== 'hajj'): ?>
            <div class="alert alert-info">الحجز متاح لحسابات الحجاج فقط.</div>
        <?php elseif ($existing): ?>
            <div class="alert alert-success">لديك حجز على هذه الخدمة: <?= badge($existing['status'], BOOKING_STATUS) ?></div>
            <a class="btn btn-ghost btn-block" href="<?= url('hajj/bookings.php') ?>">عرض حجوزاتي</a>
        <?php elseif ($left <= 0): ?>
            <div class="alert alert-error">اكتمل العدد في هذه الخدمة.</div>
        <?php else: ?>
            <form method="post" action="<?= url('hajj/book.php') ?>" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="service_id" value="<?= (int) $service['service_id'] ?>">
                <label>ملاحظة للجهة (اختياري)
                    <textarea name="notes" rows="3" maxlength="500" placeholder="مثال: نحتاج كرسي متحرك"></textarea>
                </label>
                <button class="btn btn-primary btn-block" type="submit">احجز الآن</button>
            </form>
            <p class="hint">يصلك إشعار عند تأكيد الجهة لحجزك.</p>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
