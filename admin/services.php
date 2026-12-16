<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

// المسؤول يقدر يوقف أي خدمة مخالفة
if (is_post()) {
    verify_csrf();
    $stmt = db()->prepare('UPDATE services SET is_active = 1 - is_active WHERE service_id = ?');
    $stmt->execute([(int) ($_POST['service_id'] ?? 0)]);
    flash('success', 'تم تحديث حالة الخدمة.');
    redirect('admin/services.php');
}

$services = db()->query('
    SELECT s.*, o.org_name, o.status AS org_status
    FROM services s JOIN organizations o ON o.org_id = s.org_id
    ORDER BY s.created_at DESC, s.service_id DESC
')->fetchAll();

$pageTitle = 'كل الخدمات';
require __DIR__ . '/../includes/header.php';
?>
<h1>كل الخدمات</h1>
<div class="table-wrap card">
    <table class="table">
        <thead><tr><th>الخدمة</th><th>الجهة</th><th>التصنيف</th><th>المقاعد</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
            <tr>
                <td><?= e($s['service_name']) ?></td>
                <td class="small"><?= e($s['org_name']) ?> <?= $s['org_status'] !== 'approved' ? badge($s['org_status'], ORG_STATUS) : '' ?></td>
                <td><?= e(CATEGORIES[$s['category']]) ?></td>
                <td><?= (int) $s['current_bookings'] ?> / <?= (int) $s['max_capacity'] ?></td>
                <td><?= $s['is_active'] ? '<span class="badge badge-confirmed">نشطة</span>' : '<span class="badge badge-cancelled">موقوفة</span>' ?></td>
                <td>
                    <form method="post" class="inline"><?= csrf_field() ?>
                        <input type="hidden" name="service_id" value="<?= (int) $s['service_id'] ?>">
                        <button class="btn btn-sm <?= $s['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $s['is_active'] ? 'إيقاف' : 'تفعيل' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
