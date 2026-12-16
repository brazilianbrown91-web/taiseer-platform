<?php
/** نموذج واحد للإضافة والتعديل: بدون id = إضافة، مع id = تعديل */
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('org');
$org  = current_org((int) $user['user_id']);

if ($org['status'] !== 'approved') {
    flash('error', 'إضافة الخدمات متاحة بعد اعتماد الجهة.');
    redirect('organization/dashboard.php');
}

$id = (int) ($_GET['id'] ?? $_POST['service_id'] ?? 0);
$service = ['service_name' => '', 'category' => 'health', 'description' => '', 'location' => '',
            'available_from' => '', 'available_to' => '', 'max_capacity' => '', 'current_bookings' => 0];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM services WHERE service_id = ? AND org_id = ?');
    $stmt->execute([$id, $org['org_id']]);
    $service = $stmt->fetch();
    if (!$service) {
        flash('error', 'الخدمة غير موجودة.');
        redirect('organization/services.php');
    }
}

$errors = [];
if (is_post()) {
    verify_csrf();
    foreach (['service_name', 'category', 'description', 'location', 'available_from', 'available_to', 'max_capacity'] as $f) {
        $service[$f] = post($f);
    }
    $from = strtotime($service['available_from']);
    $to   = strtotime($service['available_to']);
    $cap  = (int) $service['max_capacity'];

    if (mb_strlen($service['service_name']) < 3)        $errors[] = 'اسم الخدمة 3 أحرف على الأقل.';
    if (!isset(CATEGORIES[$service['category']]))       $errors[] = 'اختر تصنيفاً صحيحاً.';
    if (mb_strlen($service['description']) < 10)        $errors[] = 'اكتب وصفاً للخدمة (10 أحرف على الأقل).';
    if ($service['location'] === '')                     $errors[] = 'الموقع مطلوب.';
    if (!$from || !$to)                                  $errors[] = 'حدد وقت البداية والنهاية.';
    elseif ($to <= $from)                                $errors[] = 'وقت النهاية يجب أن يكون بعد وقت البداية.';
    if ($cap < 1 || $cap > 100000)                       $errors[] = 'عدد المقاعد يجب أن يكون رقماً من 1 إلى 100000.';
    if ($cap < (int) $service['current_bookings'])       $errors[] = 'لا يمكن تقليل المقاعد عن عدد الحجوزات الحالية (' . (int) $service['current_bookings'] . ').';

    if (!$errors) {
        $values = [$service['service_name'], $service['category'], $service['description'], $service['location'],
                   date('Y-m-d H:i:s', $from), date('Y-m-d H:i:s', $to), $cap];
        if ($id) {
            $stmt = db()->prepare('UPDATE services SET service_name = ?, category = ?, description = ?, location = ?,
                                   available_from = ?, available_to = ?, max_capacity = ? WHERE service_id = ? AND org_id = ?');
            $stmt->execute([...$values, $id, $org['org_id']]);
            flash('success', 'تم تحديث الخدمة.');
        } else {
            $stmt = db()->prepare('INSERT INTO services (service_name, category, description, location, available_from, available_to, max_capacity, org_id)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([...$values, $org['org_id']]);
            flash('success', 'تمت إضافة الخدمة وصارت تظهر للحجاج.');
        }
        redirect('organization/services.php');
    }
}

// تنسيق التاريخ لحقل datetime-local
$dt = fn($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';

$pageTitle = $id ? 'تعديل خدمة' : 'إضافة خدمة';
require __DIR__ . '/../includes/header.php';
?>
<a class="back" href="<?= url('organization/services.php') ?>"><?= icon('back') ?> خدماتنا</a>
<section class="card form-card">
    <h1><?= $pageTitle ?></h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="service_id" value="<?= $id ?>">
        <div class="grid-2">
            <label>اسم الخدمة<input name="service_name" value="<?= e($service['service_name']) ?>" required minlength="3"></label>
            <label>التصنيف
                <select name="category">
                    <?php foreach (CATEGORIES as $k => $label): ?>
                        <option value="<?= $k ?>" <?= $service['category'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>الوصف<textarea name="description" rows="4" required minlength="10"><?= e($service['description']) ?></textarea></label>
        <label>الموقع<input name="location" value="<?= e($service['location']) ?>" required placeholder="مثال: منى - شارع 15"></label>
        <div class="grid-3">
            <label>يبدأ<input type="datetime-local" name="available_from" value="<?= e($dt($service['available_from'])) ?>" required></label>
            <label>ينتهي<input type="datetime-local" name="available_to" value="<?= e($dt($service['available_to'])) ?>" required></label>
            <label>عدد المقاعد<input type="number" name="max_capacity" min="1" value="<?= e((string) $service['max_capacity']) ?>" required></label>
        </div>
        <button class="btn btn-primary" type="submit"><?= $id ? 'حفظ التعديلات' : 'إضافة الخدمة' ?></button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
