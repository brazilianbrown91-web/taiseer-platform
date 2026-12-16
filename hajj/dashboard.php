<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('hajj');

// عدد الحجوزات حسب الحالة في استعلام واحد (GROUP BY)
$stmt = db()->prepare('SELECT status, COUNT(*) FROM bookings WHERE user_id = ? GROUP BY status');
$stmt->execute([$user['user_id']]);
$byStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$stmt = db()->prepare("
    SELECT b.status, s.service_id, s.service_name, s.available_from, o.org_name
    FROM bookings b
    JOIN services s ON s.service_id = b.service_id
    JOIN organizations o ON o.org_id = s.org_id
    WHERE b.user_id = ? AND b.status IN ('pending','confirmed') AND s.available_to >= NOW()
    ORDER BY s.available_from
    LIMIT 5
");
$stmt->execute([$user['user_id']]);
$upcoming = $stmt->fetchAll();

$pageTitle = 'لوحتي';
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome">
    <h1>أهلاً <?= e($user['full_name']) ?></h1>
    <p>مرحباً بك في منصة تيسير لخدمات ضيوف الرحمن</p>
</section>

<div class="stats">
    <div class="stat card"><span class="stat-icon"><?= icon('clock') ?></span><strong><?= (int) ($byStatus['pending'] ?? 0) ?></strong><span>قيد المراجعة</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('check') ?></span><strong><?= (int) ($byStatus['confirmed'] ?? 0) ?></strong><span>حجوزات مؤكدة</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('flag') ?></span><strong><?= (int) ($byStatus['completed'] ?? 0) ?></strong><span>خدمات مكتملة</span></div>
</div>

<section class="card">
    <div class="section-head">
        <h2>مواعيدي القادمة</h2>
        <a href="<?= url('hajj/bookings.php') ?>">كل الحجوزات</a>
    </div>
    <?php if (!$upcoming): ?>
        <p class="empty">لا توجد مواعيد قادمة.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>الخدمة</th><th>الجهة</th><th>الموعد</th><th>الحالة</th></tr></thead>
            <tbody>
            <?php foreach ($upcoming as $b): ?>
                <tr>
                    <td><a href="<?= url('service.php?id=' . (int) $b['service_id']) ?>"><?= e($b['service_name']) ?></a></td>
                    <td><?= e($b['org_name']) ?></td>
                    <td><?= fmt_datetime($b['available_from']) ?></td>
                    <td><?= badge($b['status'], BOOKING_STATUS) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= url('services.php') ?>"><?= icon('search') ?> تصفح الخدمات واحجز الآن</a>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
