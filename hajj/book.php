<?php
/**
 * تنفيذ الحجز - أهم عملية في المنصة.
 * تتم داخل معاملة (Transaction) واحدة مع قفل صف الخدمة (SELECT ... FOR UPDATE)
 * حتى لو حجز حاجّان آخر مقعد في نفس اللحظة، واحد بس ينجح.
 */
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('hajj');

if (!is_post()) {
    redirect('services.php');
}
verify_csrf();

$serviceId = (int) ($_POST['service_id'] ?? 0);
$notes     = mb_substr(post('notes'), 0, 500);
$pdo       = db();

try {
    $pdo->beginTransaction();

    // 1) نقفل صف الخدمة: أي حجز ثاني على نفس الخدمة ينتظر لين نخلص
    $stmt = $pdo->prepare("
        SELECT s.service_id, s.service_name, s.max_capacity, s.current_bookings, s.is_active, s.available_to,
               o.user_id AS org_user_id, o.status AS org_status
        FROM services s
        JOIN organizations o ON o.org_id = s.org_id
        WHERE s.service_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();

    // 2) التحققات
    if (!$service || !$service['is_active'] || $service['org_status'] !== 'approved') {
        throw new RuntimeException('الخدمة غير متاحة.');
    }
    if (strtotime($service['available_to']) < time()) {
        throw new RuntimeException('انتهى وقت هذه الخدمة.');
    }
    if ($service['current_bookings'] >= $service['max_capacity']) {
        throw new RuntimeException('اكتمل العدد في هذه الخدمة.');
    }
    $dup = $pdo->prepare("SELECT 1 FROM bookings WHERE user_id = ? AND service_id = ? AND status IN ('pending','confirmed')");
    $dup->execute([$user['user_id'], $serviceId]);
    if ($dup->fetch()) {
        throw new RuntimeException('لديك حجز فعّال على هذه الخدمة مسبقاً.');
    }

    // 3) ننشئ الحجز ونزيد عداد المقاعد
    $pdo->prepare('INSERT INTO bookings (user_id, service_id, notes) VALUES (?, ?, ?)')
        ->execute([$user['user_id'], $serviceId, $notes !== '' ? $notes : null]);
    $pdo->prepare('UPDATE services SET current_bookings = current_bookings + 1 WHERE service_id = ?')
        ->execute([$serviceId]);

    // 4) نبلغ الجهة
    notify((int) $service['org_user_id'], 'طلب حجز جديد على خدمة: ' . $service['service_name'], 'organization/bookings.php');

    $pdo->commit(); // كل الخطوات نجحت → نحفظها مع بعض
    flash('success', 'تم إرسال طلب الحجز. يصلك إشعار عند تأكيد الجهة.');
    redirect('hajj/bookings.php');
} catch (RuntimeException $ex) {
    $pdo->rollBack(); // أي خطأ → نلغي كل الخطوات
    flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    $pdo->rollBack();
    error_log($ex->getMessage());
    flash('error', 'تعذر إتمام الحجز، حاول مرة أخرى.');
}
redirect('service.php?id=' . $serviceId);
