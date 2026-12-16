<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = db();

// أحدث الخدمات المتاحة من جهات معتمدة
$latest = $pdo->query("
    SELECT s.*, o.org_name
    FROM services s
    JOIN organizations o ON o.org_id = s.org_id
    WHERE s.is_active = 1 AND o.status = 'approved' AND s.available_to >= NOW()
    ORDER BY s.created_at DESC
    LIMIT 6
")->fetchAll();

// عدد الخدمات في كل تصنيف
$counts = $pdo->query("
    SELECT s.category, COUNT(*) AS total
    FROM services s JOIN organizations o ON o.org_id = s.org_id
    WHERE s.is_active = 1 AND o.status = 'approved' AND s.available_to >= NOW()
    GROUP BY s.category
")->fetchAll(PDO::FETCH_KEY_PAIR);

// أقرب خدمة قادمة: تظهر كبطاقة حيّة في الواجهة
$next = $pdo->query("
    SELECT s.service_id, s.service_name, s.location, s.available_from, s.category,
           s.max_capacity, s.current_bookings, o.org_name
    FROM services s JOIN organizations o ON o.org_id = s.org_id
    WHERE s.is_active = 1 AND o.status = 'approved' AND s.available_to >= NOW()
      AND s.current_bookings < s.max_capacity
    ORDER BY s.available_from ASC
    LIMIT 1
")->fetch();

$orgs = $pdo->query("SELECT org_name, org_type, description FROM organizations WHERE status = 'approved' ORDER BY org_name")->fetchAll();

$stats = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM organizations WHERE status = 'approved') AS orgs,
      (SELECT COUNT(*) FROM services WHERE is_active = 1)            AS services,
      (SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','completed')) AS served
")->fetch();

$pageTitle = 'الرئيسية';
$bodyClass = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero bleed">
    <div class="container hero-inner">
        <div class="hero-copy">
            <h1>كل خدمات ضيوف الرحمن في مكان واحد</h1>
            <p>رعاية صحية، نقل، وجبات وسقيا، وإرشاد بلغات متعددة. خدمات مجانية تقدمها جهات معتمدة في مكة المكرمة، تحجزها في دقيقة وتتابع حالة طلبك.</p>
            <form class="hero-search" action="<?= url('services.php') ?>" method="get" role="search">
                <label class="sr-only" for="hero-q">ابحث عن خدمة</label>
                <span class="hero-search-field"><?= icon('search') ?>
                    <input id="hero-q" type="search" name="q" placeholder="ابحث باسم الخدمة أو الجهة">
                </span>
                <label class="sr-only" for="hero-cat">التصنيف</label>
                <select id="hero-cat" name="category">
                    <option value="">كل التصنيفات</option>
                    <?php foreach (CATEGORIES as $key => $label): ?>
                        <option value="<?= $key ?>"><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-gold" type="submit">ابحث</button>
            </form>
            <div class="hero-chips">
                <span>الأكثر طلباً:</span>
                <?php foreach (['health', 'food', 'guide'] as $key): ?>
                    <a href="<?= url('services.php?category=' . $key) ?>"><?= CATEGORIES[$key] ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="arch"><div class="arch-inner"></div></div>
            <?php if ($next): $nLeft = (int) $next['max_capacity'] - (int) $next['current_bookings']; ?>
                <div class="float-card float-next">
                    <span class="float-label"><?= icon('clock') ?> أقرب خدمة قادمة</span>
                    <strong><?= e($next['service_name']) ?></strong>
                    <span class="float-meta"><?= icon('pin') ?> <?= e($next['location']) ?></span>
                    <span class="float-meta"><?= icon('calendar') ?> <?= fmt_datetime($next['available_from']) ?></span>
                    <span class="float-seats"><?= $nLeft ?> مقعد متاح</span>
                </div>
            <?php endif; ?>
            <div class="float-card float-ok">
                <span class="ok-dot"><?= icon('check') ?></span>
                <span><strong>تم تأكيد حجزك</strong><small>يصلك إشعار فور رد الجهة</small></span>
            </div>
        </div>
    </div>
</section>

<section class="stat-strip">
    <div><span class="strip-icon"><?= icon('shield') ?></span><strong><?= (int) $stats['orgs'] ?></strong><span>جهة معتمدة من إدارة المنصة</span></div>
    <div><span class="strip-icon"><?= icon('list') ?></span><strong><?= (int) $stats['services'] ?></strong><span>خدمة مجانية متاحة</span></div>
    <div><span class="strip-icon"><?= icon('ticket') ?></span><strong><?= (int) $stats['served'] ?></strong><span>حجز مؤكد ومكتمل</span></div>
</section>

<section class="how">
    <h2 class="section-title">كيف تحجز خدمتك</h2>
    <ol class="steps">
        <li>
            <span class="step-num">١</span>
            <h3>اختر الخدمة</h3>
            <p>تصفح حسب التصنيف أو ابحث بالاسم، وشاهد الموقع والموعد والمقاعد المتبقية.</p>
        </li>
        <li>
            <span class="step-num">٢</span>
            <h3>أرسل طلب الحجز</h3>
            <p>بحساب حاج مجاني تحجز بضغطة واحدة، والمنصة تحفظ مقعدك فوراً.</p>
        </li>
        <li>
            <span class="step-num">٣</span>
            <h3>استلم التأكيد</h3>
            <p>تراجع الجهة طلبك ويصلك إشعار بالقبول، وتتابع كل حجوزاتك من لوحتك.</p>
        </li>
    </ol>
</section>

<section>
    <h2 class="section-title">تصفح حسب التصنيف</h2>
    <div class="categories">
        <?php foreach (CATEGORIES as $key => $label): ?>
            <a class="category" href="<?= url('services.php?category=' . $key) ?>">
                <span class="category-icon"><?= icon(CATEGORY_ICONS[$key]) ?></span>
                <strong><?= $label ?></strong>
                <span class="muted"><?= (int) ($counts[$key] ?? 0) ?> خدمة</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="section-head">
        <h2 class="section-title">أحدث الخدمات</h2>
        <a class="link-more" href="<?= url('services.php') ?>">عرض كل الخدمات</a>
    </div>
    <?php if (!$latest): ?>
        <p class="empty">لا توجد خدمات متاحة حالياً.</p>
    <?php else: ?>
        <div class="cards">
            <?php foreach ($latest as $s) { require __DIR__ . '/includes/service_card.php'; } ?>
        </div>
    <?php endif; ?>
</section>

<?php if (!current_user()): ?>
<section class="org-cta">
    <div class="org-cta-copy">
        <h2>تمثّل جهة تخدم ضيوف الرحمن؟</h2>
        <p>انشر خدماتك أمام الحجاج، واستقبل طلبات الحجز وأدِرها من لوحة واحدة بدل الجداول والرسائل.</p>
        <ul>
            <li><?= icon('check') ?> إضافة الخدمات وتحديد عدد المقاعد والمواعيد</li>
            <li><?= icon('check') ?> قبول الطلبات ورفضها مع إشعار تلقائي للحاج</li>
            <li><?= icon('check') ?> إحصائيات المستفيدين وحالة كل خدمة</li>
        </ul>
    </div>
    <div class="org-cta-action">
        <a class="btn btn-gold btn-lg" href="<?= url('auth/register.php?type=org') ?>">سجّل جهتك الآن</a>
        <span>تُراجع الطلبات من إدارة المنصة قبل الاعتماد</span>
    </div>
</section>
<?php endif; ?>

<section>
    <h2 class="section-title">الجهات المعتمدة</h2>
    <div class="orgs">
        <?php foreach ($orgs as $o): ?>
            <div class="card org">
                <span class="org-avatar"><?= icon('building') ?></span>
                <div>
                    <strong><?= e($o['org_name']) ?></strong>
                    <span class="tag"><?= e(ORG_TYPES[$o['org_type']]) ?></span>
                    <p class="muted"><?= e($o['description']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
