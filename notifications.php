<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT 50');
$stmt->execute([$user['user_id']]);
$items = $stmt->fetchAll();

// بعد ما نجيبها نعلّمها كمقروءة (العداد في الأعلى يصفر من الصفحة الجاية)
db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$user['user_id']]);

$pageTitle = 'الإشعارات';
require __DIR__ . '/includes/header.php';
?>
<h1>الإشعارات</h1>
<?php if (!$items): ?>
    <p class="empty">لا توجد إشعارات.</p>
<?php else: ?>
    <ul class="notifications card">
        <?php foreach ($items as $n): ?>
            <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
                <div>
                    <?php if ($n['link']): ?>
                        <a href="<?= url($n['link']) ?>"><?= e($n['message']) ?></a>
                    <?php else: ?>
                        <?= e($n['message']) ?>
                    <?php endif; ?>
                </div>
                <span class="muted small"><?= fmt_datetime($n['created_at']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
