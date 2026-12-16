<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('hajj');

$stmt = db()->prepare("
    SELECT b.*, s.service_name, s.location, s.available_from, s.category, o.org_name
    FROM bookings b
    JOIN services s ON s.service_id = b.service_id
    JOIN organizations o ON o.org_id = s.org_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC, b.booking_id DESC
");
$stmt->execute([$user['user_id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'حجوزاتي';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <h1>حجوزاتي</h1>
    <a class="btn btn-primary" href="<?= url('services.php') ?>">+ حجز خدمة</a>
</div>
<?php if (!$bookings): ?>
    <p class="empty">لا توجد حجوزات بعد. <a href="<?= url('services.php') ?>">تصفح الخدمات</a></p>
<?php else: ?>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th>الخدمة</th><th>الجهة</th><th>الموعد</th><th>الحالة</th><th>ملاحظتك</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><a href="<?= url('service.php?id=' . (int) $b['service_id']) ?>"><?= e($b['service_name']) ?></a>
                        <div class="muted small with-icon"><?= icon('pin') ?> <?= e($b['location']) ?></div></td>
                    <td><?= e($b['org_name']) ?></td>
                    <td><?= fmt_datetime($b['available_from']) ?></td>
                    <td><?= badge($b['status'], BOOKING_STATUS) ?>
                        <?php if ($b['cancellation_reason']): ?><div class="muted small">السبب: <?= e($b['cancellation_reason']) ?></div><?php endif; ?></td>
                    <td class="small"><?= e($b['notes']) ?: '—' ?></td>
                    <td>
                        <?php if (in_array($b['status'], ['pending', 'confirmed'], true)): ?>
                            <form method="post" action="<?= url('hajj/cancel.php') ?>" class="inline-form" data-confirm="هل تريد إلغاء الحجز؟">
                                <?= csrf_field() ?>
                                <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                <input name="reason" placeholder="سبب الإلغاء (اختياري)" maxlength="500">
                                <button class="btn btn-danger btn-sm" type="submit">إلغاء</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
