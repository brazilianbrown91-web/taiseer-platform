<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

if (is_post()) {
    verify_csrf();
    $orgId     = (int) ($_POST['org_id'] ?? 0);
    $newStatus = ($_POST['action'] ?? '') === 'approve' ? 'approved' : 'rejected';

    $stmt = db()->prepare('SELECT org_id, user_id, org_name FROM organizations WHERE org_id = ?');
    $stmt->execute([$orgId]);
    if ($org = $stmt->fetch()) {
        db()->prepare('UPDATE organizations SET status = ? WHERE org_id = ?')->execute([$newStatus, $orgId]);
        notify((int) $org['user_id'], $newStatus === 'approved'
            ? 'تم اعتماد جهتك في منصة تيسير. يمكنك الآن إضافة خدماتك.'
            : 'لم يتم اعتماد جهتك. راجع بيانات الجهة وحدّثها.', 'organization/dashboard.php');
        flash('success', 'تم تحديث حالة الجهة: ' . $org['org_name']);
    }
    redirect('admin/organizations.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$filter = $_GET['status'] ?? '';
if (!isset(ORG_STATUS[$filter])) {
    $filter = '';
}
$sql = 'SELECT o.*, u.email, (SELECT COUNT(*) FROM services s WHERE s.org_id = o.org_id) AS services
        FROM organizations o JOIN users u ON u.user_id = o.user_id';
$params = [];
if ($filter !== '') {
    $sql .= ' WHERE o.status = ?';
    $params[] = $filter;
}
$sql .= " ORDER BY CASE o.status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END, o.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$orgs = $stmt->fetchAll();

$pageTitle = 'الجهات';
require __DIR__ . '/../includes/header.php';
?>
<h1>الجهات</h1>
<div class="tabs">
    <a href="?" class="<?= $filter === '' ? 'active' : '' ?>">الكل</a>
    <?php foreach (ORG_STATUS as $k => $label): ?>
        <a href="?status=<?= $k ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>
<div class="table-wrap card">
    <table class="table">
        <thead><tr><th>الجهة</th><th>النوع</th><th>الترخيص</th><th>الخدمات</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orgs as $o): ?>
            <tr>
                <td><strong><?= e($o['org_name']) ?></strong><div class="muted small"><?= e($o['email']) ?> · <?= e($o['address']) ?></div></td>
                <td><?= e(ORG_TYPES[$o['org_type']]) ?></td>
                <td><?= e($o['license_number']) ?></td>
                <td><?= (int) $o['services'] ?></td>
                <td><?= badge($o['status'], ORG_STATUS) ?></td>
                <td class="actions">
                    <?php if ($o['status'] !== 'approved'): ?>
                        <form method="post" class="inline"><?= csrf_field() ?>
                            <input type="hidden" name="org_id" value="<?= (int) $o['org_id'] ?>">
                            <button class="btn btn-primary btn-sm" name="action" value="approve">اعتماد</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($o['status'] !== 'rejected'): ?>
                        <form method="post" class="inline" data-confirm="رفض الجهة يخفي جميع خدماتها. هل تريد المتابعة؟"><?= csrf_field() ?>
                            <input type="hidden" name="org_id" value="<?= (int) $o['org_id'] ?>">
                            <button class="btn btn-danger btn-sm" name="action" value="reject">رفض</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
