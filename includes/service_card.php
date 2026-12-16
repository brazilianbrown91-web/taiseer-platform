<?php
/** بطاقة خدمة واحدة. تُستخدم داخل حلقة تعرّف المتغير $s */
$left = (int) $s['max_capacity'] - (int) $s['current_bookings'];
$pct  = $s['max_capacity'] > 0 ? round($s['current_bookings'] / $s['max_capacity'] * 100) : 100;
?>
<a class="card service-card" href="<?= url('service.php?id=' . (int) $s['service_id']) ?>">
    <div class="service-top">
        <span class="tag tag-<?= e($s['category']) ?>"><?= icon(CATEGORY_ICONS[$s['category']]) ?> <?= e(CATEGORIES[$s['category']]) ?></span>
        <?php if ($left <= 0): ?><span class="badge badge-rejected">مكتمل العدد</span><?php endif; ?>
    </div>
    <h3><?= e($s['service_name']) ?></h3>
    <p class="org-line"><?= icon('building') ?> <?= e($s['org_name']) ?></p>
    <ul class="meta-list">
        <li><?= icon('pin') ?> <?= e($s['location']) ?></li>
        <li><?= icon('calendar') ?> <?= fmt_datetime($s['available_from']) ?></li>
    </ul>
    <div class="service-foot">
        <div class="capacity" title="<?= $pct ?>% محجوز"><span style="width: <?= $pct ?>%"></span></div>
        <p class="meta"><?= max(0, $left) ?> مقعد متبقٍ من <?= (int) $s['max_capacity'] ?></p>
    </div>
</a>
