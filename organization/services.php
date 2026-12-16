<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('org');
$org  = current_org((int) $user['user_id']);

// إيقاف/تفعيل خدمة (POST)
if (is_post()) {
    verify_csrf();
    // الشرط org_id = ? يضمن إن الجهة ما تقدر تعدل خدمة جهة ثانية
    $stmt = db()->prepare('UPDATE services SET is_active = 1 - is_active WHERE service_id = ? AND org_id = ?');
    $stmt->execute([(int) ($_POST['service_id'] ?? 0), $org['org_id']]);
    flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'تم تحديث حالة الخدمة.' : 'الخدمة غير موجودة.');
    redirect('organization/services.php');
}

$stmt = db()->prepare('SELECT * FROM services WHERE org_id = ? ORDER BY available_from DESC');
$stmt->execute([$org['org_id']]);
$services = $stmt->fetchAll();

$pageTitle = 'خدماتنا';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <h1>خدماتنا</h1>
    <?php if ($org['status'] === 'approved'): ?>
        <a class="btn btn-primary" href="<?= url('organization/service_form.php') ?>">+ إضافة خدمة</a>
    <?php endif; ?>
</div>
<?php if ($org['status'] !== 'approved'): ?>
    <div class="alert alert-info">إضافة الخدمات متاحة بعد اعتماد الجهة.</div>
<?php endif; ?>

<?php if (!$services): ?>
    <p class="empty">لا توجد خدمات بعد.</p>
<?php else: ?>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th>الخدمة</th><th>التصنيف</th><th>الفترة</th><th>المقاعد</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td><?= e($s['service_name']) ?><div class="muted small with-icon"><?= icon('pin') ?> <?= e($s['location']) ?></div></td>
                    <td><?= e(CATEGORIES[$s['category']]) ?></td>
                    <td class="small"><?= fmt_datetime($s['available_from']) ?><br><?= fmt_datetime($s['available_to']) ?></td>
                    <td><?= (int) $s['current_bookings'] ?> / <?= (int) $s['max_capacity'] ?></td>
                    <td><?= $s['is_active'] ? '<span class="badge badge-confirmed">نشطة</span>' : '<span class="badge badge-cancelled">موقوفة</span>' ?></td>
                    <td class="actions">
                        <a class="btn btn-ghost btn-sm" href="<?= url('organization/service_form.php?id=' . (int) $s['service_id']) ?>">تعديل</a>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="service_id" value="<?= (int) $s['service_id'] ?>">
                            <button class="btn btn-sm <?= $s['is_active'] ? 'btn-danger' : 'btn-primary' ?>" type="submit"><?= $s['is_active'] ? 'إيقاف' : 'تفعيل' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
