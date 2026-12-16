<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pdo = db();

$stats = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM users WHERE user_type = 'hajj')            AS pilgrims,
      (SELECT COUNT(*) FROM organizations WHERE status = 'approved')   AS orgs,
      (SELECT COUNT(*) FROM organizations WHERE status = 'pending')    AS pending_orgs,
      (SELECT COUNT(*) FROM services WHERE is_active = 1)              AS services,
      (SELECT COUNT(*) FROM bookings)                                  AS bookings
")->fetch();

// الحجوزات حسب الحالة
$byStatus = $pdo->query('SELECT status, COUNT(*) FROM bookings GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

// أكثر الخدمات حجزاً (JOIN + GROUP BY + ORDER BY)
$top = $pdo->query("
    SELECT s.service_name, o.org_name, COUNT(b.booking_id) AS total
    FROM services s
    JOIN organizations o ON o.org_id = s.org_id
    LEFT JOIN bookings b ON b.service_id = s.service_id AND b.status IN ('pending','confirmed','completed')
    GROUP BY s.service_id, s.service_name, o.org_name
    ORDER BY total DESC, s.service_name
    LIMIT 5
")->fetchAll();

$pageTitle = 'لوحة المسؤول';
require __DIR__ . '/../includes/header.php';
?>
<h1>لوحة المسؤول</h1>
<?php if ($stats['pending_orgs']): ?>
    <div class="alert alert-info"><?= (int) $stats['pending_orgs'] ?> جهة تنتظر الاعتماد. <a href="<?= url('admin/organizations.php?status=pending') ?>">راجعها الآن</a></div>
<?php endif; ?>

<div class="stats">
    <div class="stat card"><span class="stat-icon"><?= icon('users') ?></span><strong><?= (int) $stats['pilgrims'] ?></strong><span>حاج مسجل</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('building') ?></span><strong><?= (int) $stats['orgs'] ?></strong><span>جهة معتمدة</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('list') ?></span><strong><?= (int) $stats['services'] ?></strong><span>خدمة نشطة</span></div>
    <div class="stat card"><span class="stat-icon"><?= icon('ticket') ?></span><strong><?= (int) $stats['bookings'] ?></strong><span>إجمالي الحجوزات</span></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>الحجوزات حسب الحالة</h2>
        <?php $max = max(1, ...array_values($byStatus ?: [0])); ?>
        <?php foreach (BOOKING_STATUS as $k => $label): $n = (int) ($byStatus[$k] ?? 0); ?>
            <div class="bar-row">
                <span><?= $label ?></span>
                <div class="bar"><span class="bar-<?= $k ?>" style="width: <?= round($n / $max * 100) ?>%"></span></div>
                <strong><?= $n ?></strong>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="card">
        <h2>أكثر الخدمات حجزاً</h2>
        <table class="table">
            <thead><tr><th>الخدمة</th><th>الجهة</th><th>حجوزات</th></tr></thead>
            <tbody>
            <?php foreach ($top as $t): ?>
                <tr><td><?= e($t['service_name']) ?></td><td class="small"><?= e($t['org_name']) ?></td><td><?= (int) $t['total'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
