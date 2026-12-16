<?php
/** إلغاء الحاج لحجزه: يرجع المقعد للخدمة ويبلغ الجهة */
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('hajj');

if (!is_post()) {
    redirect('hajj/bookings.php');
}
verify_csrf();

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$reason    = mb_substr(post('reason'), 0, 500);
$pdo       = db();

try {
    $pdo->beginTransaction();
    // نتأكد إن الحجز يخص نفس الحاج (ما يقدر يلغي حجز غيره)
    $stmt = $pdo->prepare("
        SELECT b.booking_id, b.status, b.service_id, s.service_name, o.user_id AS org_user_id
        FROM bookings b
        JOIN services s ON s.service_id = b.service_id
        JOIN organizations o ON o.org_id = s.org_id
        WHERE b.booking_id = ? AND b.user_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$bookingId, $user['user_id']]);
    $booking = $stmt->fetch();

    if (!$booking || !in_array($booking['status'], ['pending', 'confirmed'], true)) {
        throw new RuntimeException('لا يمكن إلغاء هذا الحجز.');
    }

    $pdo->prepare("UPDATE bookings SET status = 'cancelled', cancellation_reason = ? WHERE booking_id = ?")
        ->execute([$reason !== '' ? $reason : 'بدون سبب', $bookingId]);
    $pdo->prepare('UPDATE services SET current_bookings = current_bookings - 1 WHERE service_id = ? AND current_bookings > 0')
        ->execute([$booking['service_id']]);
    notify((int) $booking['org_user_id'], 'ألغى حاج حجزه في خدمة: ' . $booking['service_name'], 'organization/bookings.php');

    $pdo->commit();
    flash('success', 'تم إلغاء الحجز.');
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    $pdo->rollBack();
    error_log($ex->getMessage());
    flash('error', 'تعذر إلغاء الحجز.');
}
redirect('hajj/bookings.php');
