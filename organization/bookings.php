<?php
/**
 * طلبات الحجز على خدمات الجهة.
 * التحولات المسموحة: قيد المراجعة → مؤكد أو مرفوض، مؤكد → مكتمل.
 */
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('org');
$org  = current_org((int) $user['user_id']);

const TRANSITIONS = [
    'confirm'  => ['from' => 'pending',   'to' => 'confirmed', 'msg' => 'تم تأكيد حجزك في خدمة: '],
    'reject'   => ['from' => 'pending',   'to' => 'rejected',  'msg' => 'تم رفض طلب حجزك في خدمة: '],
    'complete' => ['from' => 'confirmed', 'to' => 'completed', 'msg' => 'تم تسجيل استفادتك من خدمة: '],
];

if (is_post()) {
    verify_csrf();
    $action    = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $pdo       = db();

    try {
        if (!isset(TRANSITIONS[$action])) {
            throw new RuntimeException('إجراء غير معروف.');
        }
        $t = TRANSITIONS[$action];
        $pdo->beginTransaction();
        // الحجز لازم يكون على خدمة تابعة لنفس الجهة
        $stmt = $pdo->prepare('
            SELECT b.booking_id, b.status, b.user_id, b.service_id, s.service_name
            FROM bookings b JOIN services s ON s.service_id = b.service_id
            WHERE b.booking_id = ? AND s.org_id = ?
            FOR UPDATE
        ');
        $stmt->execute([$bookingId, $org['org_id']]);
        $booking = $stmt->fetch();

        if (!$booking || $booking['status'] !== $t['from']) {
            throw new RuntimeException('لا يمكن تنفيذ هذا الإجراء على الحجز.');
        }
        $pdo->prepare('UPDATE bookings SET status = ? WHERE booking_id = ?')->execute([$t['to'], $bookingId]);
        if ($action === 'reject') {
            // الرفض يرجع المقعد
            $pdo->prepare('UPDATE services SET current_bookings = current_bookings - 1 WHERE service_id = ? AND current_bookings > 0')
                ->execute([$booking['service_id']]);
        }
        notify((int) $booking['user_id'], $t['msg'] . $booking['service_name'], 'hajj/bookings.php');
        $pdo->commit();
        flash('success', 'تم تحديث الحجز إلى: ' . BOOKING_STATUS[$t['to']]);
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($ex->getMessage());
        flash('error', 'تعذر تحديث الحجز.');
    }
    redirect('organization/bookings.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$filter = $_GET['status'] ?? '';
if (!isset(BOOKING_STATUS[$filter])) {
    $filter = '';
}

$sql = 'SELECT b.*, s.service_name, s.available_from, u.full_name, u.phone, u.nationality
        FROM bookings b
        JOIN services s ON s.service_id = b.service_id
        JOIN users u ON u.user_id = b.user_id
        WHERE s.org_id = ?';
$params = [$org['org_id']];
if ($filter !== '') {
    $sql .= ' AND b.status = ?';
    $params[] = $filter;
}
$sql .= " ORDER BY CASE b.status WHEN 'pending' THEN 1 WHEN 'confirmed' THEN 2 WHEN 'completed' THEN 3 WHEN 'rejected' THEN 4 ELSE 5 END, b.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'طلبات الحجز';
require __DIR__ . '/../includes/header.php';
?>
<h1>طلبات الحجز</h1>
<div class="tabs">
    <a href="?" class="<?= $filter === '' ? 'active' : '' ?>">الكل</a>
    <?php foreach (BOOKING_STATUS as $k => $label): ?>
        <a href="?status=<?= $k ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>
<?php if (!$bookings): ?>
    <p class="empty">لا توجد طلبات.</p>
<?php else: ?>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th>الحاج</th><th>الخدمة</th><th>الملاحظة</th><th>تاريخ الطلب</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= e($b['full_name']) ?><div class="muted small"><?= e($b['nationality']) ?> · <span dir="ltr"><?= e($b['phone']) ?></span></div></td>
                    <td><?= e($b['service_name']) ?><div class="muted small"><?= fmt_datetime($b['available_from']) ?></div></td>
                    <td class="small"><?= e($b['notes']) ?: '—' ?>
                        <?php if ($b['cancellation_reason']): ?><div class="muted">سبب الإلغاء: <?= e($b['cancellation_reason']) ?></div><?php endif; ?></td>
                    <td class="small"><?= fmt_datetime($b['created_at']) ?></td>
                    <td><?= badge($b['status'], BOOKING_STATUS) ?></td>
                    <td class="actions">
                        <?php foreach (TRANSITIONS as $action => $t): if ($b['status'] !== $t['from']) continue; ?>
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                <input type="hidden" name="action" value="<?= $action ?>">
                                <button class="btn btn-sm <?= $action === 'reject' ? 'btn-danger' : 'btn-primary' ?>" type="submit">
                                    <?= ['confirm' => 'تأكيد', 'reject' => 'رفض', 'complete' => 'تم تقديم الخدمة'][$action] ?>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
