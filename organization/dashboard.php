<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('org');
$org  = current_org((int) $user['user_id']);

$stmt = db()->prepare("
    SELECT
      (SELECT COUNT(*) FROM services WHERE org_id = :o1)                                  AS services,
      (SELECT COUNT(*) FROM services WHERE org_id = :o2 AND is_active = 1)                AS active_services,
      (SELECT COUNT(*) FROM bookings b JOIN services s ON s.service_id = b.service_id
         WHERE s.org_id = :o3 AND b.status = 'pending')                                   AS pending,
      (SELECT COUNT(*) FROM bookings b JOIN services s ON s.service_id = b.service_id
         WHERE s.org_id = :o4 AND b.status IN ('confirmed','completed'))                  AS served
");
$stmt->execute(['o1' => $org['org_id'], 'o2' => $org['org_id'], 'o3' => $org['org_id'], 'o4' => $org['org_id']]);
$stats = $stmt->fetch();

// نسبة الإشغال لكل خدمة
$stmt = db()->prepare('SELECT service_id, service_name, current_bookings, max_capacity, is_active FROM services WHERE org_id = ? ORDER BY available_from');
$stmt->execute([$org['org_id']]);
$services = $stmt->fetchAll();

$pageTitle = 'لوحة الجهة';
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome">
    <h1><?= e($org['org_name']) ?></h1>
    <p>حالة الجهة: <?= badge($org['status'], ORG_STATUS) ?></p>
</section>

<?php if ($org['status'] === 'pending'): ?>
    <div class="alert alert-info">جهتك قيد المراجعة من إدارة المنصة. بعد الاعتماد يمكنك إضافة خدماتك لتظهر للحجاج.</div>
<?php elseif ($org['status'] === 'rejected'): ?>
    <div class="alert alert-error">لم يتم اعتماد الجهة. تواصل مع إدارة المنصة وحدّث بيانات الجهة.</div>
<?php endif; ?>

<div class="stats">
    <div class="stat card"><span class="stat-icon"><?= icon('list') ?></span><strong><?= (int) $stats['services'] ?></strong><span>إجمالي الخدمات</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('activity') ?></span><strong><?= (int) $stats['active_services'] ?></strong><span>خدمات نشطة</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('inbox') ?></span><strong><?= (int) $stats['pending'] ?></strong><span>طلبات تنتظر الرد</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('users') ?></span><strong><?= (int) $stats['served'] ?></strong><span>حاج مستفيد</span></div>
</div>

<section class="card">
    <div class="section-head">
        <h2>إشغال الخدمات</h2>
        <?php if ($org['status'] === 'approved'): ?>
            <a class="btn btn-primary" href="<?= url('organization/service_form.php') ?>">+ إضافة خدمة</a>
        <?php endif; ?>
    </div>
    <?php if (!$services): ?>
        <p class="empty">لم تُضف أي خدمة بعد.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>الخدمة</th><th>المقاعد</th><th>الإشغال</th><th>الحالة</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): $pct = $s['max_capacity'] ? round($s['current_bookings'] / $s['max_capacity'] * 100) : 0; ?>
                <tr>
                    <td><?= e($s['service_name']) ?></td>
                    <td><?= (int) $s['current_bookings'] ?> / <?= (int) $s['max_capacity'] ?></td>
                    <td><div class="capacity"><span style="width: <?= $pct ?>%"></span></div></td>
                    <td><?= $s['is_active'] ? '<span class="badge badge-confirmed">نشطة</span>' : '<span class="badge badge-cancelled">موقوفة</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
